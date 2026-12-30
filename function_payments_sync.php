<?php
if (!defined('direct')) {
  die('Sorry');
}

/**
 * Sync payments for a specific customer and show a summary
 *
 * @param PDO $db
 * @param int $member_id
 */
function syncCustomerPayments(PDO $db, int $member_id)
{
  $messages = []; // store messages to show in summary

  // Get member info
  $checkMemQuery = 'SELECT * FROM members WHERE id=:member_id';
  $checkMemSql = $db->prepare($checkMemQuery);
  $checkMemSql->execute([':member_id' => $member_id]);
  $memberRows = $checkMemSql->fetch(PDO::FETCH_ASSOC);

  if (!$memberRows) {
    $messages[] = "No customer found with ID {$member_id}";
  } else {
    $sale_price = $memberRows['sale_price'];
    $max_discount = $memberRows['max_discount'];
    $special_discount = $memberRows['special_discount'];
    $sale_type = $memberRows['sale_type'];
    $released = $memberRows['released'];

    //SHOW SYNC//
    $messages[] = "START CUSTOMER {$memberRows['id_no']}";

    if ($sale_type == 'installment') {
      $min_advance = $memberRows['min_advance'];
      $duration = $memberRows['installment_duration'];
      $financial_charge = $memberRows['financial_charge'];
      $principle = $sale_price - ($max_discount + $special_discount + $min_advance);
      $financialChargeTotal = $financial_charge == 'yes' ? $principle * 0.025 * $duration : 0;

      $finalDeal = $principle + $financialChargeTotal;
      $monthly = $finalDeal / $duration;
      $balance = $finalDeal;

      $initialBalance = $sale_price - ($max_discount + $special_discount + $min_advance);

      // Payments query
      $checkPayQuery = "SELECT id, installment_id, payment_date, taken_by, user, type, method, payment_of, referenceDate, referenceNumber, agent_id, payment_master_id, remarks, max_discount, sum(amount) as amount
      FROM payments
      WHERE user=:member_id AND type IN ('first', 'bookingfee', 'additionaladvance', 'installment', 'final', 'cash', 'exchange')
      GROUP BY payment_date, method, referenceDate, referenceNumber
      ORDER BY payment_date";

      $checkPaySql = $db->prepare($checkPayQuery);
      $checkPaySql->execute([':member_id' => $memberRows['id']]);
      $checkPayRowsAll = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);

      if ($checkPayRowsAll) {
        $downPaymentsCount = 0;
        $downPaymentsSum = 0;
        $totalPaymentsSum = 0;
        $totalPaymentsDisSum = 0;

        foreach ($checkPayRowsAll as $index => $checkPayRows) {
          // FIRST or ADDITIONAL ADVANCE
          if ($checkPayRows['type'] == 'first' || $checkPayRows['type'] == 'additionaladvance' || $checkPayRows['type'] == 'bookingfee') {
            $payCheck = 'SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date)';
            $paySql = $db->prepare($payCheck);
            $paySql->execute([':member_id' => $memberRows['id'], ':payment_date' => $checkPayRows['payment_date']]);
            $payCount = $paySql->rowCount();

            if ($payCount == 0) {
              $addPay = "INSERT into payment_master(user, installment_id, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance, isFirstPay)
              VALUES(:user, :installment_id, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance, :isFirstPay)";

              $addPaySql = $db->prepare($addPay);
              $addPaySql->execute([
                ':user' => $memberRows['id'],
                ':installment_id' => $checkPayRows['installment_id'],
                ':referenceDate' => $checkPayRows['referenceDate'],
                ':referenceNumber' => $checkPayRows['referenceNumber'],
                ':type' => 'normal',
                ':method' => $checkPayRows['method'],
                ':payment_date' => $checkPayRows['payment_date'],
                ':amount' => $checkPayRows['amount'],
                ':balance' => $initialBalance,
                ':taken_by' => $checkPayRows['taken_by'],
                ':agent_id' => $checkPayRows['agent_id'],
                ':isFirstPay' => 1,
              ]);
              $payment_master_id = $db->lastInsertId();

              $updatePay = $db->prepare('UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1');
              $updatePay->execute([
                ':payment_master_id' => $payment_master_id,
                ':payment_id' => $checkPayRows['id'],
              ]);
            } else {
              if ($downPaymentsCount == 0) {
                $newBalance1 = $sale_price - ($max_discount + $special_discount) - $checkPayRows['amount'];

                $updatePay = 'UPDATE payment_master
                SET amount=:amount, balance=:balance, installment_id=:installment_id, isFirstPay=:isFirstPay
                WHERE user=:user AND payment_date=:payment_date';
                $updateSql = $db->prepare($updatePay);
                $updateSql->execute([
                  ':user' => $memberRows['id'],
                  ':payment_date' => $checkPayRows['payment_date'],
                  ':amount' => $checkPayRows['amount'],
                  ':balance' => $newBalance1,
                  ':installment_id' => $checkPayRows['installment_id'],
                  ':isFirstPay' => 1,
                ]);

                $messages[] = "Index: ({$index}) => Type: {$checkPayRows['type']} | Payment Date: {$checkPayRows['payment_date']} | Amount: {$checkPayRows['amount']} | Balance: {$newBalance1}";
              } else {
                $lastBalanceQuery = "SELECT amount, balance
                FROM payment_master
                WHERE user = :member_id AND DATE(payment_date) <= :payment_date
                ORDER BY payment_date DESC, id DESC
                LIMIT 1";

                $lastBalanceStmt = $db->prepare($lastBalanceQuery);
                $lastBalanceStmt->execute([
                  ':member_id' => $member_id,
                  ':payment_date' => $checkPayRows['payment_date'],
                ]);

                $lastRow = $lastBalanceStmt->fetch(PDO::FETCH_ASSOC);
                $lastBalance = $lastRow ? (float) $lastRow['balance'] : 0;
                $lastPayment = $lastRow ? (float) $lastRow['amount'] : 0;
                $newBalance2 = $lastBalance + $lastPayment - (float) $checkPayRows['amount'];

                $updatePay = 'UPDATE payment_master
                SET amount=:amount, balance=:balance, installment_id=:installment_id, isFirstPay=:isFirstPay
                WHERE user=:user AND payment_date=:payment_date';
                $updateSql = $db->prepare($updatePay);
                $updateSql->execute([
                  ':user' => $memberRows['id'],
                  ':payment_date' => $checkPayRows['payment_date'],
                  ':amount' => $checkPayRows['amount'],
                  ':balance' => $newBalance2,
                  ':installment_id' => $checkPayRows['installment_id'],
                  ':isFirstPay' => 1,
                ]);

                $messages[] = "Index: ({$index}) => Type: {$checkPayRows['type']} | Payment Date: {$checkPayRows['payment_date']} | Amount: {$checkPayRows['amount']} | Balance: {$newBalance2}";
              }
              $downPaymentsCount++;
              $downPaymentsSum += $checkPayRows['amount'];
            }

            //update down-payment total on installment schema
            $checkInstQuery = 'SELECT * FROM installments WHERE user=:member_id LIMIT 1';
            $checkInstSql = $db->prepare($checkInstQuery);
            $checkInstSql->execute([':member_id' => $memberRows['id']]);
            $checkInstRow = $checkInstSql->fetch(PDO::FETCH_ASSOC);

            if ($checkInstRow) {
              $updateInstaQuery = 'UPDATE installments
              SET first_payment = :first_payment, balance = :balance, monthly_payment = :monthly_payment, final_amount=:final_amount, principle_amount=:principle_amount, status=:status
              WHERE user = :member_id AND id = :installment_id';

              $updateInstaSql = $db->prepare($updateInstaQuery);
              $updateInstaSql->execute([
                ':member_id' => $memberRows['id'],
                ':installment_id' => $checkInstRow['id'],
                ':first_payment' => (float) $downPaymentsSum,
                ':balance' => (float) $balance,
                ':monthly_payment' => $monthly,
                ':final_amount' => $finalDeal,
                ':principle_amount' => $principle,
                ':status' => $balance <= 0 ? 'complete' : 'active',
              ]);
              $messages[] = "Index: ({$index}) => Installment Status Updated => Balance: {$balance}";
            }

            //update down-payment total on installment schema
            $updateMemQuery = 'UPDATE members SET min_advance=:min_advance WHERE id=:member_id';
            $updateMemSql = $db->prepare($updateMemQuery);
            $updateMemSql->execute([
              ':member_id' => $memberRows['id'],
              ':min_advance' => $downPaymentsSum,
            ]);
          } elseif ($checkPayRows['type'] == 'final') {
            $balance = 0;

            $payCheck = 'SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1;';
            $paySql = $db->prepare($payCheck);
            $paySql->execute([':member_id' => $memberRows['id'], ':payment_date' => $checkPayRows['payment_date']]);
            $payCount = $paySql->rowCount();

            if ($payCount == 0) {
              $addPay = "INSERT into payment_master(installment_id, user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, max_discount, discountGiven, balance)
              VALUES(:installment_id, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :max_discount, :discountGiven, :balance)";
              $addPaySql = $db->prepare($addPay);
              $addPaySql->execute([
                ':user' => $memberRows['id'],
                ':installment_id' => $checkPayRows['installment_id'],
                ':referenceDate' => $checkPayRows['referenceDate'],
                ':referenceNumber' => $checkPayRows['referenceNumber'],
                ':type' => 'normal',
                ':method' => $checkPayRows['method'],
                ':payment_date' => $checkPayRows['payment_date'],
                ':amount' => $checkPayRows['amount'],
                ':max_discount' => $checkPayRows['max_discount'],
                ':discountGiven' => $checkPayRows['max_discount'] > 0 ? '1' : '0',
                ':balance' => $balance,
                ':taken_by' => $checkPayRows['taken_by'],
                ':agent_id' => $checkPayRows['agent_id'],
              ]);
              $payment_master_id = $db->lastInsertId();

              $updatePay = $db->prepare('UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1');
              $updatePay->execute([
                ':payment_master_id' => $payment_master_id,
                ':payment_id' => $checkPayRows['id'],
              ]);

              $messages[] = "Index: ({$index}) => Type: {$checkPayRows['type']} | Payment Date: {$checkPayRows['payment_date']} | Amount: {$checkPayRows['amount']} | Discount: {$checkPayRows['max_discount']} | Balance: {$balance}";
            } else {
              $updatePay = 'UPDATE payment_master
              SET amount=:amount, max_discount=:max_discount, balance=:balance, installment_id=:installment_id
              WHERE user=:user AND payment_date=:payment_date';
              $updateSql = $db->prepare($updatePay);
              $updateSql->execute([
                ':user' => $memberRows['id'],
                ':installment_id' => $checkPayRows['installment_id'],
                ':payment_date' => $checkPayRows['payment_date'],
                ':amount' => $checkPayRows['amount'],
                ':max_discount' => $checkPayRows['max_discount'],
                ':balance' => $balance,
              ]);

              $messages[] = "Index: ({$index}) => Type: {$checkPayRows['type']} | Payment Date: {$checkPayRows['payment_date']} | Amount: {$checkPayRows['amount']} | Discount: {$checkPayRows['max_discount']} | Balance: {$balance}";
            }

            $totalPaymentsSum += $checkPayRows['amount'];
            $totalPaymentsDisSum += $checkPayRows['max_discount'];
          } else {
            // Remaining installment payments
            $balance -= $checkPayRows['amount'];

            $payCheck = 'SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1;';
            $paySql = $db->prepare($payCheck);
            $paySql->execute([':member_id' => $memberRows['id'], ':payment_date' => $checkPayRows['payment_date']]);
            $payCount = $paySql->rowCount();

            if ($payCount == 0) {
              $addPay = "INSERT into payment_master(installment_id, user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, max_discount, discountGiven, balance)
              VALUES(:installment_id, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :max_discount, :discountGiven, :balance)";
              $addPaySql = $db->prepare($addPay);
              $addPaySql->execute([
                ':user' => $memberRows['id'],
                ':installment_id' => $checkPayRows['installment_id'],
                ':referenceDate' => $checkPayRows['referenceDate'],
                ':referenceNumber' => $checkPayRows['referenceNumber'],
                ':type' => 'normal',
                ':method' => $checkPayRows['method'],
                ':payment_date' => $checkPayRows['payment_date'],
                ':amount' => $checkPayRows['amount'],
                ':max_discount' => $checkPayRows['max_discount'],
                ':discountGiven' => $checkPayRows['max_discount'] > 0 ? '1' : '0',
                ':balance' => $balance,
                ':taken_by' => $checkPayRows['taken_by'],
                ':agent_id' => $checkPayRows['agent_id'],
              ]);
              $payment_master_id = $db->lastInsertId();

              $updatePay = $db->prepare('UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1');
              $updatePay->execute([
                ':payment_master_id' => $payment_master_id,
                ':payment_id' => $checkPayRows['id'],
              ]);

              $messages[] = "Index: ({$index}) => Type: {$checkPayRows['type']} | Payment Date: {$checkPayRows['payment_date']} | Amount: {$checkPayRows['amount']} | Discount: {$checkPayRows['max_discount']} | Balance: {$balance}";
            } else {
              $updatePay = 'UPDATE payment_master
              SET amount=:amount, max_discount=:max_discount, discountGiven=:discountGiven, balance=:balance, installment_id=:installment_id
              WHERE user=:user AND payment_date=:payment_date';

              $updateSql = $db->prepare($updatePay);
              $updateSql->execute([
                ':user' => $memberRows['id'],
                ':installment_id' => $checkPayRows['installment_id'],
                ':payment_date' => $checkPayRows['payment_date'],
                ':amount' => $checkPayRows['amount'],
                ':max_discount' => $checkPayRows['max_discount'],
                ':discountGiven' => $checkPayRows['max_discount'] > 0 ? '1' : '0',
                ':balance' => $balance,
              ]);

              $messages[] = "Index: ({$index}) => Type: {$checkPayRows['type']} | Payment Date: {$checkPayRows['payment_date']} | Amount: {$checkPayRows['amount']} | Discount: {$checkPayRows['max_discount']} | Balance: {$balance}";
            }

            $totalPaymentsSum += $checkPayRows['amount'];
            $totalPaymentsDisSum += $checkPayRows['max_discount'];
          }
        }

        $messages[] = "<hr>Final Calculation => Down-Payments({$downPaymentsCount}) = {$downPaymentsSum} | Total Payments = {$totalPaymentsSum} | Total Pay. Discounts = {$totalPaymentsDisSum}";

        //After all payments processed, calculate new deal balance
        $finalPaid = $totalPaymentsSum + $totalPaymentsDisSum;
        $finalBalance = $finalDeal - $finalPaid;

        // Check if final payment exists, then set balance to 0
        $checkFinalPayQuery = 'SELECT * FROM payments WHERE user=:member_id AND type = "final" LIMIT 1';
        $checkFinalPaySql = $db->prepare($checkFinalPayQuery);
        $checkFinalPaySql->execute([':member_id' => $memberRows['id']]);
        $checkFinalPayRow = $checkFinalPaySql->fetch(PDO::FETCH_ASSOC);

        if ($checkFinalPayRow) {
          $finalBalance = 0;
        }

        //update down-payment total on installment schema
        $checkInstQuery = 'SELECT * FROM installments WHERE user=:member_id LIMIT 1';
        $checkInstSql = $db->prepare($checkInstQuery);
        $checkInstSql->execute([':member_id' => $memberRows['id']]);
        $checkInstRow = $checkInstSql->fetch(PDO::FETCH_ASSOC);

        if ($checkInstRow) {
          $updateInstaQuery = 'UPDATE installments
              SET balance = :balance, status=:status, final_amount=:final_amount, principle_amount=:principle_amount
              WHERE user = :member_id AND id = :installment_id';

          $updateInstaSql = $db->prepare($updateInstaQuery);
          $updateInstaSql->execute([
            ':member_id' => $memberRows['id'],
            ':installment_id' => $checkInstRow['id'],
            ':balance' => (float) $finalBalance,
            ':final_amount' => $finalDeal,
            ':principle_amount' => $principle,
            ':status' => $finalBalance <= 0 ? 'complete' : 'active',
          ]);
          $messages[] = "Installment Updated => Deal Amount: {$finalDeal} | Principle Amount: {$principle} | Total Paid: {$finalPaid} | Balance: {$finalBalance}";
        }
      } else {
        $messages[] = 'No payment records found in installment sales';
      }
    } else {
      // Get grouped payments by payment_date
      $checkPayQuery = "SELECT id, installment_id, payment_date, taken_by, user, type, method, payment_of, referenceDate, referenceNumber, agent_id, payment_master_id, remarks, max_discount, SUM(amount) AS amount
      FROM payments
      WHERE user = :member_id AND type IN ('cash', 'bookingfee')
      GROUP BY payment_date
      ORDER BY payment_date";
      $checkPaySql = $db->prepare($checkPayQuery);
      $checkPaySql->execute([':member_id' => $memberRows['id']]);
      $checkPayRowsAll = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);

      $paymentsCount = 0;
      $paymentsSum = 0;

      // Initial balance = price − all discounts
      $initialBalance = $sale_price - ($max_discount + $special_discount);
      $messages[] = "Sale Price: {$sale_price} | Max Discount: {$max_discount} | Special Discount: {$special_discount} | Initial Balance: {$initialBalance}";

      // START PROCESS
      if ($checkPayRowsAll) {
        foreach ($checkPayRowsAll as $index => $checkPayRows) {
          // Check existing master record
          $pmCheck = $db->prepare('SELECT * FROM payment_master WHERE user = :user AND DATE(payment_date) = DATE(:payment_date) LIMIT 1');
          $pmCheck->execute([
            ':user' => $memberRows['id'],
            ':payment_date' => $checkPayRows['payment_date'],
          ]);
          $pmRow = $pmCheck->fetch(PDO::FETCH_ASSOC);

          // =========================================================================
          // CASE 1: PAYMENT MASTER DOES NOT EXIST → CREATE NEW MASTER ROW
          // =========================================================================
          if (!$pmRow) {
            $newMasterQuery = "INSERT INTO payment_master(user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance, isFirstPay)
            VALUES (:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance, :isFirstPay)";
            $newMasterStmt = $db->prepare($newMasterQuery);
            $newMasterStmt->execute([
              ':user' => $memberRows['id'],
              ':referenceDate' => $checkPayRows['referenceDate'],
              ':referenceNumber' => $checkPayRows['referenceNumber'],
              ':agent_id' => $checkPayRows['agent_id'],
              ':taken_by' => $checkPayRows['taken_by'],
              ':type' => 'normal',
              ':method' => $checkPayRows['method'],
              ':payment_date' => $checkPayRows['payment_date'],
              ':amount' => $checkPayRows['amount'],
              ':balance' => $initialBalance,
              ':isFirstPay' => 1,
            ]);
            $payment_master_id = $db->lastInsertId();

            // Update payments table
            $updatePayment = $db->prepare('UPDATE payments SET payment_master_id = :pm_id, balance = :balance WHERE id = :pid LIMIT 1');
            $updatePayment->execute([
              ':pm_id' => $payment_master_id,
              ':pid' => $checkPayRows['id'],
              ':balance' => $initialBalance,
            ]);

            // Store messages
            $messages[] = "Index ($index) => NEW MASTER CREATED | Date: {$checkPayRows['payment_date']} | Amount: {$checkPayRows['amount']} | Balance: {$initialBalance}";
          }
          // =========================================================================
          // CASE 2: PAYMENT MASTER EXISTS → UPDATE EXISTING
          // =========================================================================
          else {
            if ($paymentsCount == 0) {
              // First payment balance
              $newBalance1 = $initialBalance - $checkPayRows['amount'];

              // Update master
              $updatePM = $db->prepare('UPDATE payment_master SET amount=:amount, balance=:balance, isFirstPay=:isFirstPay WHERE id = :pm_id');
              $updatePM->execute([
                ':pm_id' => $pmRow['id'],
                ':amount' => $checkPayRows['amount'],
                ':balance' => $newBalance1,
                ':isFirstPay' => 1,
              ]);

              // Update payments table
              $updatePayment = $db->prepare('UPDATE payments SET payment_master_id = :pm_id, balance = :balance WHERE id = :pid LIMIT 1');
              $updatePayment->execute([
                ':pid' => $checkPayRows['id'],
                ':pm_id' => $pmRow['id'],
                ':balance' => $newBalance1,
              ]);

              $messages[] = "Index ($index) => FIRST PAYMENT UPDATED | Amount: {$checkPayRows['amount']} | Balance: {$newBalance1}";
            } else {
              // Get last balance BEFORE current date
              $lastBalanceStmt = $db->prepare("SELECT amount, balance
              FROM payment_master
              WHERE user = :user AND DATE(payment_date) <= :pdate
              ORDER BY payment_date DESC, id DESC LIMIT 1");

              $lastBalanceStmt->execute([
                ':user' => $memberRows['id'],
                ':pdate' => $checkPayRows['payment_date'],
              ]);

              $lastRow = $lastBalanceStmt->fetch(PDO::FETCH_ASSOC);

              $lastBalance = $lastRow ? (float) $lastRow['balance'] : 0;
              $lastPayment = $lastRow ? (float) $lastRow['amount'] : 0;
              // Formula: prev balance + prev amount – current amount
              $newBalance2 = $lastBalance + $lastPayment - (float) $checkPayRows['amount'];

              // Update master
              $updatePM = $db->prepare('UPDATE payment_master SET amount = :amount, balance = :balance WHERE id = :pm_id');
              $updatePM->execute([
                ':pm_id' => $pmRow['id'],
                ':amount' => $checkPayRows['amount'],
                ':balance' => $newBalance2,
              ]);

              // Update payments table
              $updatePayment = $db->prepare('UPDATE payments SET payment_master_id = :pm_id, balance = :balance WHERE id = :pid LIMIT 1');
              $updatePayment->execute([
                ':pm_id' => $pmRow['id'],
                ':pid' => $checkPayRows['id'],
                ':balance' => $newBalance2,
              ]);
              $messages[] = "Index ($index) => UPDATED | Amount: {$checkPayRows['amount']} | Balance: {$newBalance2}";
            }
          }
          // Track totals
          $paymentsCount++;
          $paymentsSum += $checkPayRows['amount'];
        }

        // -------------------------------------------------------------------------
        // FINAL SUMMARY
        // -------------------------------------------------------------------------
        $finalDiscounts = $max_discount + $special_discount;
        $finalPaid = $paymentsSum;
        $finalBalance = $sale_price - $finalDiscounts - $finalPaid;
        $messages[] = "<hr>Final => Sale Price: {$sale_price} | Discount: {$finalDiscounts} | Payments: {$paymentsSum} | Balance: {$finalBalance}";
      } else {
        $messages[] = 'No payment records found.';
      }
    }

    $messages[] = "END CUSTOMER {$memberRows['id_no']}";
  }

  // Show summary in SweetAlert
  $messagesHtml = implode('<br>', $messages);
  echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
  <script>
    Swal.fire({
      title: 'Customer Payment Sync Summary',
      html: '<div style=\"text-align: left; max-height: 400px; overflow-y: auto;\">{$messagesHtml}</div>',
      width: '1000px',
      icon: 'info',
      // timer: 3000,             // Auto close after 5 seconds
      // timerProgressBar: true,  // Show progress bar
      didOpen: () => {
        const progressBar = Swal.getTimerProgressBar();
        progressBar.style.height = '8px';              // Thicker bar
        progressBar.style.borderRadius = '4px';        // Rounded corners
        progressBar.style.background = 'linear-gradient(90deg, #4caf50, #81c784)'; // Gradient color
      }
    });
  </script>";
}

function calculateOneTimePayment($db, $member_id, $start_date, $today_date, $sale_price, $max_discount, $financial_charge)
{
  /* ----------------------------------------------------------
        1. GET FIRST PAYMENT TOTAL
    -----------------------------------------------------------*/
  $firstPayQuery = "
        SELECT SUM(amount) AS amount
        FROM payments
        WHERE (type='first' OR type='bookingfee' OR type='additionaladvance')
        AND user = :member_id
        LIMIT 1
    ";
  $firstPaySql = $db->prepare($firstPayQuery);
  $firstPaySql->execute([':member_id' => $member_id]);
  $firstPayTotal = (float) $firstPaySql->fetch(PDO::FETCH_OBJ)->amount;

  /* ----------------------------------------------------------
        2. GET INSTALLMENT PAYMENT TOTAL
    -----------------------------------------------------------*/
  $installmentPayQuery = "
        SELECT SUM(amount) AS amount
        FROM payments
        WHERE type='installment'
        AND user = :member_id
        LIMIT 1
    ";
  $installmentPaySql = $db->prepare($installmentPayQuery);
  $installmentPaySql->execute([':member_id' => $member_id]);
  $installmentPayTotal = (float) $installmentPaySql->fetch(PDO::FETCH_OBJ)->amount;

  /* ----------------------------------------------------------
        3. CALCULATE MONTH DIFFERENCE
    -----------------------------------------------------------*/
  $s_date = new DateTime($start_date);
  $t_date = new DateTime($today_date); // ⬅ YOUR PASSED DATE

  $o_interval = $t_date->diff($s_date);
  $o_months = $o_interval->format('%y') * 12 + $o_interval->format('%m') + 1;

  /* ----------------------------------------------------------
        4. MAIN PRICE CALCULATION
    -----------------------------------------------------------*/
  $after_discount = (float) $sale_price - (float) $max_discount;
  $subTotal = $after_discount - $firstPayTotal;

  $installmentCharge = 0;
  if ($financial_charge === 'yes') {
    $installmentCharge = $subTotal * 0.025;
  }

  $totalInstallmentCharge = $installmentCharge * $o_months;
  $finalPrice = $totalInstallmentCharge + $subTotal;

  $monthlyPaymentFinal = $finalPrice / $o_months;
  $o_installmentTotal = $monthlyPaymentFinal * $o_months;

  /* ----------------------------------------------------------
        5. FINAL BALANCE
    -----------------------------------------------------------*/
  $o_pay_balance = $o_installmentTotal - $installmentPayTotal;

  /* ----------------------------------------------------------
        6. RETURN ALL VALUES
    -----------------------------------------------------------*/
  return [
    'months' => $o_months,
    'monthly_payment' => $monthlyPaymentFinal,
    'total_installment' => $o_installmentTotal,
    'firstPayTotal' => $firstPayTotal,
    'installmentPayTotal' => $installmentPayTotal,
    'o_pay_balance' => $o_pay_balance,
    'today_date' => $today_date,
  ];
}
