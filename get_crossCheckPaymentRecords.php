<?php
if (!defined('direct')) {
    die('Sorry');
}


/**
 * Global function to cross-check payment records for a member
 * @param int $member_id The ID of the member to process
 * @param PDO $db The database connection object
 * @return array Result of the operation with status and message
 */
function crossCheckPaymentRecords($member_id) {
    include 'config.php';

    $result = [
        'status' => 'error',
        'message' => 'Unknown error occurred',
        'details' => []
    ];
    
    try {
        // Check if member exists
        $checkMemQuery = "SELECT * FROM members WHERE id=:member_id";
        $checkMemSql = $db->prepare($checkMemQuery);
        $checkMemSql->execute(array(':member_id' => $member_id));
        
        if ($checkMemSql->rowCount() == 0) {
            $result['message'] = "Member with ID {$member_id} not found";
            return $result;
        }
        
        $memberData = $checkMemSql->fetch(PDO::FETCH_ASSOC);
        $result['details']['member'] = $memberData;
        
        // Initialize variables
        $sale_price = $memberData['sale_price'];
        $max_discount = $memberData['max_discount'];
        $special_discount = $memberData['special_discount'];
        $sale_type = $memberData['sale_type'];
        $min_advance = 0;
        $financialChargeTotal = 0;
        $principle = 0;
        $finalDeal = 0;
        $monthly = 0;
        $balance = 0;
        $initialBalance = 0;
        
        $result['details']['calculations'] = [
            'sale_price' => $sale_price,
            'max_discount' => $max_discount,
            'special_discount' => $special_discount,
            'sale_type' => $sale_type
        ];
        
        if ($sale_type == 'installment') {
            $min_advance = $memberData['min_advance'];
            $duration = $memberData['installment_duration'];
            $financial_charge = $memberData['financial_charge'];
            $principle = $sale_price - ($max_discount + $special_discount + $min_advance);
            
            if ($financial_charge == 'yes') {
                $financialChargeTotal = ($principle * 0.025) * $duration;
            } else {
                $financialChargeTotal = 0;
            }
            
            $finalDeal = $principle + $financialChargeTotal;
            $monthly = $finalDeal / $duration;
            $balance = $finalDeal;
            $initialBalance = $sale_price - ($max_discount + $special_discount + $min_advance);
            
            $result['details']['calculations']['min_advance'] = $min_advance;
            $result['details']['calculations']['duration'] = $duration;
            $result['details']['calculations']['financial_charge'] = $financial_charge;
            $result['details']['calculations']['principle'] = $principle;
            $result['details']['calculations']['financialChargeTotal'] = $financialChargeTotal;
            $result['details']['calculations']['finalDeal'] = $finalDeal;
            $result['details']['calculations']['monthly'] = $monthly;
            $result['details']['calculations']['initialBalance'] = $initialBalance;
            
            // Process installment payments
            $checkPayQuery = "SELECT id, installment_id, payment_date, taken_by, user, type, method, payment_of, referenceDate, referenceNumber, agent_id, payment_master_id, remarks, sum(amount) as amount
                FROM payments 
                WHERE user=:member_id AND type IN ('first', 'bookingfee', 'additionaladvance', 'installment', 'final', 'cash', 'exchange')
                GROUP BY payment_date
                ORDER BY payment_date";
                
            $checkPaySql = $db->prepare($checkPayQuery);
            $checkPaySql->execute(array(':member_id' => $member_id));
            
            if ($checkPaySql->rowCount() > 0) {
                $payments = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);
                $result['details']['payments'] = $payments;
                $result['details']['payment_processing'] = [];
                
                foreach ($payments as $payment) {
                    $paymentProcessing = processInstallmentPayment($payment, $memberData, $db, $initialBalance, $balance, $monthly, $min_advance, $special_discount);
                    $balance = $paymentProcessing['updated_balance'];
                    $result['details']['payment_processing'][] = $paymentProcessing;
                }
            } else {
                $result['details']['payment_processing'] = "No payment records found in installment sales";
            }
        } else {
            // Process cash sales
            $checkPayQuery = "SELECT id, installment_id, payment_date, taken_by, user, type, method, payment_of, referenceDate, referenceNumber, agent_id, payment_master_id, remarks, sum(amount) as amount
                FROM payments 
                WHERE user=:member_id AND type = 'cash'
                GROUP BY payment_date
                ORDER BY payment_date";
                
            $checkPaySql = $db->prepare($checkPayQuery);
            $checkPaySql->execute(array(':member_id' => $member_id));
            
            if ($checkPaySql->rowCount() > 0) {
                $payments = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);
                $result['details']['payments'] = $payments;
                $result['details']['payment_processing'] = [];
                
                $final_price = $sale_price - $max_discount;
                $initialBalance = $final_price;
                
                foreach ($payments as $payment) {
                    $paymentProcessing = processCashPayment($payment, $memberData, $db, $initialBalance, $special_discount, $final_price);
                    $initialBalance = $paymentProcessing['updated_balance'];
                    $result['details']['payment_processing'][] = $paymentProcessing;
                }
            } else {
                $result['details']['payment_processing'] = "No payment records found in full cash sales";
            }
        }
        
        $result['status'] = 'success';
        $result['message'] = "Cross-check completed successfully for member ID: {$member_id}";
        
    } catch (Exception $e) {
        $result['message'] = "Error processing member ID {$member_id}: " . $e->getMessage();
    }
    
    return $result;
}

/**
 * Process installment payment records
 */
function processInstallmentPayment($payment, $memberData, $db, $initialBalance, $balance, $monthly, $min_advance, $special_discount) {
    include 'config.php';

    $processingResult = [
        'payment_id' => $payment['id'],
        'payment_date' => $payment['payment_date'],
        'type' => $payment['type'],
        'amount' => $payment['amount'],
        'actions_taken' => [],
        'updated_balance' => $balance
    ];
    
    $member_id = $memberData['id'];
    
    if ($payment['type'] == 'first' || $payment['type'] == 'additionaladvance') {
        // Check if payment master record exists
        $payCheck = "SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1";
        $paySql = $db->prepare($payCheck);
        $paySql->execute(array(':member_id' => $member_id, ':payment_date' => $payment['payment_date']));
        
        if ($paySql->rowCount() == 0) {
            // Create new payment master record
            $addPay = "INSERT into payment_master(user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
                VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";
                
            $addPaySql = $db->prepare($addPay);
            $addPaySql->execute(array(
                ':user' => $member_id,
                ':referenceDate' => $payment['referenceDate'],
                ':referenceNumber' => $payment['referenceNumber'],
                ':type' => 'normal',
                ':method' => $payment['method'],
                ':payment_date' => $payment['payment_date'],
                ':amount' => $payment['amount'],
                ':balance' => $initialBalance,
                ':taken_by' => $payment['taken_by'],
                ':agent_id' => $payment['agent_id'],
            ));
            
            $payment_master_id = $db->lastInsertId();
            
            // Update payment record with master ID
            $updatePay = $db->prepare("UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1");
            $updatePay->execute(array(
                ':payment_master_id' => $payment_master_id,
                ':payment_id' => $payment['id'],
            ));
            
            $processingResult['actions_taken'][] = "Created payment master record (ID: {$payment_master_id})";
            
            // Update installment schema
            updateInstallmentSchema($member_id, $db, $min_advance, $special_discount, $initialBalance, $monthly);
            $processingResult['actions_taken'][] = "Updated installment schema";
            
        } else {
            // Update existing payment master record
            $updatePay = "UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND payment_date=:payment_date";
            $updateSql = $db->prepare($updatePay);
            $updateSql->execute(array(
                ':user' => $member_id,
                ':payment_date' => $payment['payment_date'],
                ':amount' => $payment['amount'],
                ':balance' => $initialBalance
            ));
            
            $processingResult['actions_taken'][] = "Updated payment master record";
            
            // Update installment schema
            updateInstallmentSchema($member_id, $db, $min_advance, $special_discount, $initialBalance, $monthly);
            $processingResult['actions_taken'][] = "Updated installment schema";
        }
    } else {
        // Process regular installment payments
        $processingResult['updated_balance'] = $balance - $payment['amount'];
        
        // Check if payment master record exists
        $payCheck = "SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1";
        $paySql = $db->prepare($payCheck);
        $paySql->execute(array(':member_id' => $member_id, ':payment_date' => $payment['payment_date']));
        
        if ($paySql->rowCount() == 0) {
            // Create new payment master record
            $addPay = "INSERT into payment_master(installment_id, user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
                VALUES(:installment_id, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";
                
            $addPaySql = $db->prepare($addPay);
            $addPaySql->execute(array(
                ':user' => $member_id,
                ':installment_id' => $payment['installment_id'],
                ':referenceDate' => $payment['referenceDate'],
                ':referenceNumber' => $payment['referenceNumber'],
                ':type' => 'normal',
                ':method' => $payment['method'],
                ':payment_date' => $payment['payment_date'],
                ':amount' => $payment['amount'],
                ':balance' => $processingResult['updated_balance'],
                ':taken_by' => $payment['taken_by'],
                ':agent_id' => $payment['agent_id'],
            ));
            
            $payment_master_id = $db->lastInsertId();
            
            // Update payment record with master ID
            $updatePay = $db->prepare("UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1");
            $updatePay->execute(array(
                ':payment_master_id' => $payment_master_id,
                ':payment_id' => $payment['id'],
            ));
            
            $processingResult['actions_taken'][] = "Created payment master record (ID: {$payment_master_id})";
        } else {
            // Update existing payment master record
            $updatePay = "UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND installment_id=:installment_id AND payment_date=:payment_date";
            $updateSql = $db->prepare($updatePay);
            $updateSql->execute(array(
                ':user' => $member_id,
                ':installment_id' => $payment['installment_id'],
                ':payment_date' => $payment['payment_date'],
                ':amount' => $payment['amount'],
                ':balance' => $processingResult['updated_balance']
            ));
            
            $processingResult['actions_taken'][] = "Updated payment master record";
        }
        
        // Update installment balance
        $updateInstaQuery = "UPDATE installments SET balance=:balance WHERE user=:member_id AND id=:installment_id";
        $updateInstaSql = $db->prepare($updateInstaQuery);
        $updateInstaSql->execute(array(
            ':member_id' => $member_id,
            ':installment_id' => $payment['installment_id'],
            ':balance' => $processingResult['updated_balance']
        ));
        
        $processingResult['actions_taken'][] = "Updated installment balance";
    }
    
    return $processingResult;
}

/**
 * Process cash payment records
 */
function processCashPayment($payment, $memberData, $db, $initialBalance, $special_discount, $final_price) {
    include 'config.php';

    $processingResult = [
        'payment_id' => $payment['id'],
        'payment_date' => $payment['payment_date'],
        'type' => $payment['type'],
        'amount' => $payment['amount'],
        'actions_taken' => [],
        'updated_balance' => $initialBalance
    ];
    
    $member_id = $memberData['id'];
    
    // Adjust balance based on payment method
    if ($payment['method'] == 'exchange') {
        $processingResult['updated_balance'] = $final_price - $special_discount;
    } else {
        $processingResult['updated_balance'] -= $payment['amount'];
    }
    
    // Check if payment master record exists
    $payCheck = "SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1";
    $paySql = $db->prepare($payCheck);
    $paySql->execute(array(':member_id' => $member_id, ':payment_date' => $payment['payment_date']));
    
    if ($paySql->rowCount() == 0) {
        // Create new payment master record
        $addPay = "INSERT into payment_master(user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
            VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";
            
        $addPaySql = $db->prepare($addPay);
        $addPaySql->execute(array(
            ':user' => $member_id,
            ':referenceDate' => $payment['referenceDate'],
            ':referenceNumber' => $payment['referenceNumber'],
            ':type' => 'normal',
            ':method' => $payment['method'],
            ':payment_date' => $payment['payment_date'],
            ':amount' => $payment['amount'],
            ':balance' => $processingResult['updated_balance'],
            ':taken_by' => $payment['taken_by'],
            ':agent_id' => $payment['agent_id'],
        ));
        
        $payment_master_id = $db->lastInsertId();
        
        // Update payment record with master ID and balance
        $updatePay = $db->prepare("UPDATE payments SET payment_master_id=:payment_master_id, balance=:balance WHERE id=:payment_id LIMIT 1");
        $updatePay->execute(array(
            ':payment_master_id' => $payment_master_id,
            ':balance' => $processingResult['updated_balance'],
            ':payment_id' => $payment['id'],
        ));
        
        $processingResult['actions_taken'][] = "Created payment master record (ID: {$payment_master_id})";
    } else {
        $paymentMaster = $paySql->fetch(PDO::FETCH_ASSOC);
        
        // Update payment master record
        $updatePayMaster = "UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND id=:payment_master_id";
        $updatePaySql = $db->prepare($updatePayMaster);
        $updatePaySql->execute(array(
            ':user' => $member_id,
            ':payment_master_id' => $paymentMaster['id'],
            ':amount' => $payment['amount'],
            ':balance' => $processingResult['updated_balance']
        ));
        
        // Update payment record with balance
        $updatePay = $db->prepare("UPDATE payments SET payment_master_id=:payment_master_id, balance=:balance WHERE id=:payment_id LIMIT 1");
        $updatePay->execute(array(
            ':payment_master_id' => $paymentMaster['id'],
            ':balance' => $processingResult['updated_balance'],
            ':payment_id' => $payment['id'],
        ));
        
        $processingResult['actions_taken'][] = "Updated payment master record (ID: {$paymentMaster['id']})";
    }
    
    return $processingResult;
}

/**
 * Update installment schema
 */
function updateInstallmentSchema($member_id, $db, $min_advance, $special_discount, $initialBalance, $monthly) {
    include 'config.php';

    $checkInstQuery = "SELECT * FROM installments WHERE balance > 0 AND user=:member_id";
    $checkInstSql = $db->prepare($checkInstQuery);
    $checkInstSql->execute(array(':member_id' => $member_id));
    
    if ($checkInstSql->rowCount() > 0) {
        if ($special_discount > 0) {
            $updateInstaQuery = "UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id";
            $updateInstaSql = $db->prepare($updateInstaQuery);
            $updateInstaSql->execute(array(
                ':member_id' => $member_id,
                ':first_payment' => $special_discount,
                ':balance' => $initialBalance,
                ':monthly_payment' => $monthly
            ));
        } else {
            $updateInstaQuery = "UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id";
            $updateInstaSql = $db->prepare($updateInstaQuery);
            $updateInstaSql->execute(array(
                ':member_id' => $member_id,
                ':first_payment' => $min_advance,
                ':balance' => $initialBalance,
                ':monthly_payment' => $monthly
            ));
        }
    }
}
?>
