<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}
?>
<div class="row">
    <div class="large-12 columns">
        <h4><i class="icon-cart"></i>Payment</h4>
        <?php

        $memberQuery = "SELECT * FROM members WHERE id=:id LIMIT 1";
        $memberSql = $db->prepare($memberQuery);
        $memberSql->execute(array(':id' => $_GET['id']));
        $memberCount = $memberSql->rowCount();
        if ($memberCount == 0) {
            echo "<div class='label alert'><h2>Sorry Customer Not Found</h2></div>";
        } else {
            if (isset($_GET['id'])) {
                try {

                    $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($memberRows as $memberRows) {

                        $principleAmount = 0;
                        $installmentCharge = 0;

                        $member_id = (int) ($_GET['id']);
                        $product_id = (int) ($memberRows['product']);
                        $sale_price = (float)($memberRows['sale_price']);
                        $min_advance = (float)($memberRows['min_advance']);
                        $max_discount = (float)($memberRows['max_discount']);
                        $duration = (int) $memberRows['installment_duration'];
                        $principleAmount = $sale_price - $max_discount - $min_advance;


                        if (isset($_GET['action'])) {

                            $instalQuery = "SELECT * FROM installments WHERE id=:installment LIMIT 1";
                            $instalSql = $db->prepare($instalQuery);
                            $instalSql->execute(array(':installment' => $_GET['action']));
                            $instalRows = $instalSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($instalRows as $instalRows) {

                                $installmentPaidTotal = 0;
                                $principlePaidTotal = 0;
                                $monthlyBalance = 0;
                                $due_months = 0;
                                $due_total = 0;
                                $dueBalance = 0;
                                $totalPayable = 0;

                                $monthly_payment = (float) $instalRows['monthly_payment'];
                                $total_balance = (float) $instalRows['balance'];
                                $start_date = new DateTime($instalRows['date']);
                                $next_due_date = new DateTime($instalRows['next_due_date']);
                                $d1 = strtotime($instalRows['next_due_date']);
                                $d2 = date('y-m-d', $d1);
                                $due_pay_date = new DateTime($d2);
                                $nowDate = new DateTime();

                                /////DUE RELATED/////
                                $diff = $due_pay_date->diff($nowDate);
                                $yearsInMonths = $diff->format('%r%y') * 12;
                                $months = $diff->format('%r%m');
                                $due_months = (int)$yearsInMonths + (int)$months;

                                // echo "(yearsInMonths + months)" . $due_months . "<br>";

                                if ($due_months > 0) {
                                    $dueBalance = $due_months * $monthly_payment;
                                    $due_total = $dueBalance;

                                    // echo "due_months > 0|dueBalance" . $dueBalance . "<br>";
                                    // echo "due_months > 0|due_total" . $due_total . "<br>";
                                } else {
                                    $payQuery = "SELECT COUNT(DISTINCT id) AS paidMonths, payment_of, sum(paid) as paidPrinciple
                                    FROM (SELECT id, sum(amount) as paid, type, payment_of FROM payments 
                                    WHERE (type='installment' || type ='final') AND installment_id=:installment_id AND DATE_FORMAT(payment_of, '%Y %m') = DATE_FORMAT(:payment_of, '%Y %m') GROUP BY payment_of ORDER BY payment_of) x 
                                    GROUP BY x.id";

                                    $paySql = $db->prepare($payQuery);
                                    $paySql->execute(array(
                                        ':installment_id' => $_GET['action'],
                                        ':payment_of' => $instalRows['next_due_date'],
                                    ));

                                    $payCount = $paySql->rowCount();
                                    if ($payCount > 0) {
                                        $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($payRows as $payRows) {
                                            $due_months += (int) $payRows['paidMonths'];
                                            $monthlyBalance += (float) $monthly_payment - (float) $payRows['paidPrinciple'];
                                        }
                                    }
                                    // echo "due_months > 0|due_months" . $due_months . "<br>";
                                    // echo "due_months > 0|monthlyBalance" . $monthlyBalance . "<br>";
                                    $due_total =  $monthlyBalance;
                                }
                                /////DUE RELATED/////                           

                                $installmentCharge = 0;
                                if ($memberRows['financial_charge'] == 'yes') {
                                    $installmentCharge = $principleAmount * 0.025;
                                }

                                $totalInstallmentCharge = $installmentCharge * $duration;
                                $installmentTotal = $totalInstallmentCharge + $principleAmount;

                                // echo "<hr>";
                                // echo "due_months > 0|principleAmount" . $principleAmount . "<br>";
                                // echo "due_months > 0|installmentCharge" . $installmentCharge . "<br>";

                                // echo "<hr>";
                                // echo "due_months > 0|totalInstallmentCharge" . $totalInstallmentCharge . "<br>";
                                // echo "due_months > 0|installmentTotal" . $installmentTotal . "<br>";

                                // echo "<hr>";
                                // echo "due_months > 0|monthly" . ($duration * $monthly_payment) . "<br>";

                                $paySumQuery = "SELECT sum(amount) as amount
                                FROM payments WHERE type='installment' AND installment_id=:installment_id                             
                                ORDER BY id";
                                $paySumSql = $db->prepare($paySumQuery);
                                $paySumSql->execute(array(':installment_id' => $_GET['action']));
                                $paidTotal = (float)$paySumSql->fetch(PDO::FETCH_OBJ)->amount;
                                $installmentPaidTotal =  $paidTotal;
                                // echo $paySum;                        

                                do {
                                    if ($paidTotal >= (float)$monthly_payment) {
                                        $balance = $paidTotal - $monthly_payment;
                                        $principle = $monthly_payment - $installmentCharge;
                                        $principlePaidTotal += $principle;
                                        $paidTotal = $balance;
                                    } else {
                                        $principlePaidTotal += $paidTotal;
                                        break;
                                    }
                                } while ($paidTotal > 0);

                                // echo "due_months > 0|installmentPaidTotal" . $installmentPaidTotal . "<br>";
                                // echo "due_months > 0|principlePaidTotal" . $principlePaidTotal . "<br>";
                                $installmentBalance =  $installmentTotal - $installmentPaidTotal;
                                $principleBalance =  $principleAmount - $principlePaidTotal;
                                $totalPayable = $principleBalance + $due_total;
                            }

        ?>
                            <fieldset class="large-3 panel columns">
                                <legend>SCHEMA DETAILS</legend>
                                <span>Satrt Date : <b><?php echo $start_date->format('y-m-d')  ?></b></span><br>
                                <span>Monthly Payment : <b><?php echo number_format($monthly_payment, 2) ?></b></span><br>
                                <span>Duration : <b><?php echo $duration ?></b></span>
                            </fieldset>
                            <fieldset class="large-3 panel columns">
                                <legend>DUE DETAILS</legend>
                                <span>Next Due Date : <b><?php echo $next_due_date->format('y-m-d')  ?></b></span><br>
                                <span>Due Months : <b><?php echo $due_months  ?></b></span><br>
                                <span style="color:red; font-weight:bold;">Due Balance : <b><?php echo number_format($due_total, 2) ?></b></span>
                            </fieldset>
                            <fieldset class="large-3 panel columns">
                                <legend>PRINCIPLE DETAILS</legend>
                                <span>Principle Total : <b><?php echo number_format($principleAmount, 2) ?></b></span><br>
                                <span>Principle Paid : <b><?php echo number_format($principlePaidTotal, 2) ?></b></span><br>
                                <span style="color:red; font-weight:bold;">Principle Balance : <b><?php echo number_format($principleBalance, 2)  ?></b></span>
                            </fieldset>
                            <fieldset class="large-3 panel columns">
                                <legend>INSTALLMENT DETAILS</legend>
                                <span>Installment Total : <b><?php echo number_format($installmentTotal, 2) ?></b></span><br>
                                <span>Installment Paid : <b><?php echo number_format($installmentPaidTotal, 2) ?></b></span><br>
                                <span style="color:red; font-weight:bold;">Installment Balance : <b><?php echo number_format($installmentBalance, 2)  ?></b></span>
                            </fieldset>

                            <?php
                            $advance_months = ceil($principleBalance / $monthly_payment);
                            $total_months = (int)$advance_months + (int)$due_months;
                            // echo "due_total" . $due_total . "<br>";
                            // echo "due_months" . $due_months . "<br>";
                            // echo "advance_months" . $advance_months . "<br>";
                            // echo "total_months" . ((int)$advance_months + (int)$due_months) . "<br>";

                            if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {

                                $paid_amount = (float)number_format($_POST['amount'], 2, '.', '');
                                $payment_date = ($_POST['payment_date']);
                                $method = ($_POST['method']);
                                $referenceDateCheque = ($_POST['referenceDateCheque']);
                                $referenceNumberCheque = ($_POST['referenceNumberCheque']);
                                $referenceDateTransfer = ($_POST['referenceDateTransfer']);
                                $referenceNumberTransfer = ($_POST['referenceNumberTransfer']);
                                $referenceDateCorporate = ($_POST['referenceDateCorporate']);
                                $referenceNumberCorporate = ($_POST['referenceNumberCorporate']);

                                $referenceDate = NULL;
                                $referenceNumber = NULL;
                                if ($method == 'cheque') {
                                    $referenceDate = $referenceDateCheque;
                                    $referenceNumber = $referenceNumberCheque;
                                }
                                if ($method == 'banktransfer') {
                                    $referenceDate = $referenceDateTransfer;
                                    $referenceNumber = $referenceNumberTransfer;
                                }
                                if ($method == 'corporate') {
                                    $referenceDate = $referenceDateCorporate;
                                    $referenceNumber = $referenceNumberCorporate;
                                }
                                $master_type = 'normal';

                                //Payment Master Table
                                $sql = "INSERT into payment_master(product, user, referenceDate,referenceNumber,agent_id,taken_by, type, method,payment_date,installment_id,amount, balance) 
                                     VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by, :type, :method,:payment_date,:installment_id,:amount, :balance)";

                                $q = $db->prepare($sql);
                                $q->execute(array(
                                    ':product' => $product_id,
                                    ':user' => $member_id,
                                    ':referenceDate' => $referenceDate,
                                    ':referenceNumber' => $referenceNumber,
                                    ':type' =>  $master_type,
                                    ':method' =>  $method,
                                    ':payment_date' => date('Y-m-d H:i:s'),
                                    ':installment_id' => $_GET['action'],
                                    ':amount' => $paid_amount,
                                    ':taken_by' => $_SESSION['staff_id'],
                                    ':agent_id' => $_SESSION['agent_id'],
                                    ':balance' => ($total_balance - $paid_amount)
                                ));
                                $payment_master_id = $db->lastInsertId();
                                ///Payment Master Table

                                for ($x = 1; $x <= $total_months; $x++) {

                                    if (round($paid_amount, 2) > 0 && round($due_total, 2) > 0) {
                                        if ($x == 1) {
                                            $payment_date = strtotime($instalRows['next_due_date']);
                                            $payment_date = date('y-m-d', $payment_date);

                                            $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0";
                                            $balanceSql = $db->prepare($balancePay);
                                            $balanceSql->execute(array(
                                                ':product' => $product_id,
                                                ':user' => $member_id,
                                                ':payment_of' => $payment_date
                                            ));
                                            $balanceCount = $balanceSql->rowCount();

                                            // echo "balanceCount" . $balanceCount . "<br>";

                                            if ($balanceCount > 0) {
                                                $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);
                                                foreach ($balanceRows as $balanceRows) {
                                                    $balance = (float) $balanceRows['balance'];

                                                    // echo "balance" . round($balance, 2) . "<br>";
                                                    // echo "paid_amount" . round($paid_amount, 2) . "<br>";

                                                    if (round($balance, 2) >= round($paid_amount, 2)) {

                                                        $date = strtotime($payment_date);
                                                        $payment_date = date('Y-m-d H:i:s', $date);

                                                        $monthly_balance = $balance - $paid_amount;
                                                        $monthly_amount = $paid_amount;

                                                        try {

                                                            echo "1";

                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;
                                                        $due_total = +$due_total - $monthly_amount;

                                                        try {

                                                            if ($monthly_balance > 0) {
                                                                $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            } else {
                                                                $date =  strtotime("+1 months", strtotime($payment_date));
                                                                $next_due_date = date('Y-m-d H:i:s', $date);

                                                                $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':next_due_date' => $next_due_date,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            }
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                    } else {

                                                        $payment_date =  strtotime("+" . ($x) . " months", strtotime($instalRows['next_due_date']));
                                                        $payment_date = date('y-m-d', $payment_date);

                                                        $monthly_balance = 0;
                                                        $monthly_amount = $balance;
                                                        try {
                                                            echo "2";

                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;
                                                        $due_total = +$due_total - $monthly_amount;
                                                        try {

                                                            if ($monthly_balance > 0) {
                                                                $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            } else {
                                                                $date =  strtotime("+1 months", strtotime($payment_date));
                                                                $next_due_date = date('Y-m-d H:i:s', $date);

                                                                $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':next_due_date' => $next_due_date,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            }
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                    }
                                                }
                                            } else if (round($monthly_payment, 2) >= round($paid_amount, 2)) {

                                                $monthly_balance = $monthly_payment - $paid_amount;
                                                $monthly_amount = $paid_amount;

                                                try {

                                                    echo "3";

                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                        VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                    $q = $db->prepare($sql);
                                                    $q->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $member_id,
                                                        ':referenceDate' => $referenceDate,
                                                        ':referenceNumber' => $referenceNumber,
                                                        ':payment_of' => $payment_date,
                                                        ':method' =>  $method,
                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                        ':installment_id' => $_GET['action'],
                                                        ':amount' => $monthly_amount,
                                                        ':type' => "installment",
                                                        ':balance' => $monthly_balance,
                                                        ':taken_by' => $_SESSION['staff_id'],
                                                        ':agent_id' => $_SESSION['agent_id'],
                                                        ':payment_master_id' => $payment_master_id
                                                    ));
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }

                                                $total_balance = +$total_balance - $monthly_amount;
                                                $paid_amount = +$paid_amount - $monthly_amount;
                                                $due_total = +$due_total - $monthly_amount;
                                                try {

                                                    if ($monthly_balance > 0) {
                                                        $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    } else {
                                                        $date =  strtotime("+1 months", strtotime($payment_date));
                                                        $next_due_date = date('Y-m-d H:i:s', $date);

                                                        $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':next_due_date' => $next_due_date,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    }
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }
                                            } else {
                                                $monthly_balance = 0;
                                                $monthly_amount = $monthly_payment;
                                                try {
                                                    echo "4";
                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                        VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                    $q = $db->prepare($sql);
                                                    $q->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $member_id,
                                                        ':referenceDate' => $referenceDate,
                                                        ':referenceNumber' => $referenceNumber,
                                                        ':payment_of' => $payment_date,
                                                        ':method' =>  $method,
                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                        ':installment_id' => $_GET['action'],
                                                        ':amount' => $monthly_amount,
                                                        ':type' => "installment",
                                                        ':balance' => $monthly_balance,
                                                        ':taken_by' => $_SESSION['staff_id'],
                                                        ':agent_id' => $_SESSION['agent_id'],
                                                        ':payment_master_id' => $payment_master_id
                                                    ));
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }

                                                $total_balance = +$total_balance - $monthly_amount;
                                                $paid_amount = +$paid_amount - $monthly_amount;
                                                $due_total = +$due_total - $monthly_amount;
                                                try {

                                                    if ($monthly_balance > 0) {
                                                        $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    } else {
                                                        $date =  strtotime("+1 months", strtotime($payment_date));
                                                        $next_due_date = date('Y-m-d H:i:s', $date);

                                                        $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':next_due_date' => $next_due_date,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    }
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }
                                            }
                                        } else {
                                            $payment_date =  strtotime("+" . ($x - 1) . " months", strtotime($instalRows['next_due_date']));
                                            $payment_date = date('y-m-d', $payment_date);

                                            $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0";
                                            $balanceSql = $db->prepare($balancePay);
                                            $balanceSql->execute(array(
                                                ':product' => $product_id,
                                                ':user' => $member_id,
                                                ':payment_of' => $payment_date
                                            ));
                                            $balanceCount = $balanceSql->rowCount();

                                            if ($balanceCount > 0) {
                                                $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);

                                                foreach ($balanceRows as $balanceRows) {
                                                    $balance = (float) $balanceRows['balance'];

                                                    if (round($balance, 2) >= round($paid_amount, 2)) {

                                                        $monthly_balance = $balance - $paid_amount;
                                                        $monthly_amount = $paid_amount;

                                                        try {
                                                            echo "5";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;
                                                        $due_total = +$due_total - $monthly_amount;
                                                        try {

                                                            if ($monthly_balance > 0) {
                                                                $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            } else {
                                                                $date =  strtotime("+1 months", strtotime($payment_date));
                                                                $next_due_date = date('Y-m-d H:i:s', $date);

                                                                $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':next_due_date' => $next_due_date,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            }
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                    } else {
                                                        $monthly_balance = 0;
                                                        $monthly_amount = $balance;
                                                        try {
                                                            echo "6";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;
                                                        $due_total = +$due_total - $monthly_amount;
                                                        try {

                                                            if ($monthly_balance > 0) {
                                                                $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            } else {
                                                                $date =  strtotime("+1 months", strtotime($payment_date));
                                                                $next_due_date = date('Y-m-d H:i:s', $date);

                                                                $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                $q = $db->prepare($sql);
                                                                $q->execute(array(
                                                                    ':balance' => $total_balance,
                                                                    ':next_due_date' => $next_due_date,
                                                                    ':installment' => $_GET['action']
                                                                ));
                                                            }
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                    }
                                                }
                                            } else if (round($monthly_payment, 2) >= round($paid_amount, 2)) {

                                                $monthly_balance = $monthly_payment - $paid_amount;
                                                $monthly_amount = $paid_amount;

                                                try {
                                                    echo "7";
                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                        VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                    $q = $db->prepare($sql);
                                                    $q->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $member_id,
                                                        ':referenceDate' => $referenceDate,
                                                        ':referenceNumber' => $referenceNumber,
                                                        ':payment_of' => $payment_date,
                                                        ':method' =>  $method,
                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                        ':installment_id' => $_GET['action'],
                                                        ':amount' => $monthly_amount,
                                                        ':type' => "installment",
                                                        ':balance' => $monthly_balance,
                                                        ':taken_by' => $_SESSION['staff_id'],
                                                        ':agent_id' => $_SESSION['agent_id'],
                                                        ':payment_master_id' => $payment_master_id
                                                    ));
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }

                                                $total_balance = +$total_balance - $monthly_amount;
                                                $paid_amount = +$paid_amount - $monthly_amount;
                                                $due_total = +$due_total - $monthly_amount;
                                                try {

                                                    if ($monthly_balance > 0) {
                                                        $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    } else {
                                                        $date =  strtotime("+1 months", strtotime($payment_date));
                                                        $next_due_date = date('Y-m-d H:i:s', $date);

                                                        $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':next_due_date' => $next_due_date,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    }
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }
                                            } else {

                                                $monthly_balance = 0;
                                                $monthly_amount = $monthly_payment;

                                                try {
                                                    echo "8";
                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                        VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                    $q = $db->prepare($sql);
                                                    $q->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $member_id,
                                                        ':referenceDate' => $referenceDate,
                                                        ':referenceNumber' => $referenceNumber,
                                                        ':payment_of' => $payment_date,
                                                        ':method' =>  $method,
                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                        ':installment_id' => $_GET['action'],
                                                        ':amount' => $monthly_amount,
                                                        ':type' => "installment",
                                                        ':balance' => $monthly_balance,
                                                        ':taken_by' => $_SESSION['staff_id'],
                                                        ':agent_id' => $_SESSION['agent_id'],
                                                        ':payment_master_id' => $payment_master_id
                                                    ));
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }

                                                $total_balance = +$total_balance - $monthly_amount;
                                                $paid_amount = +$paid_amount - $monthly_amount;
                                                $due_total = +$due_total - $monthly_amount;
                                                try {

                                                    if ($monthly_balance > 0) {
                                                        $sql = "UPDATE installments SET balance=:balance WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    } else {
                                                        $date =  strtotime("+1 months", strtotime($payment_date));
                                                        $next_due_date = date('Y-m-d H:i:s', $date);

                                                        $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                        $q = $db->prepare($sql);
                                                        $q->execute(array(
                                                            ':balance' => $total_balance,
                                                            ':next_due_date' => $next_due_date,
                                                            ':installment' => $_GET['action']
                                                        ));
                                                    }
                                                } catch (PDOException $e) {
                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                }
                                            }
                                        }
                                    } else {

                                        for ($x = 1; $x <= $total_months; $x++) {

                                            if (round($paid_amount, 2) > 0 && round($principleBalance, 2) > 0) {

                                                if ($x == 1) {

                                                    $payment_date =  strtotime("+" . $x + 1 . " months", strtotime($instalRows['next_due_date']));
                                                    $payment_date = date('y-m-d', $payment_date);

                                                    $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0 ORDER BY id DESC LIMIT 1";
                                                    $balanceSql = $db->prepare($balancePay);
                                                    $balanceSql->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $member_id,
                                                        ':payment_of' => $payment_date
                                                    ));
                                                    $balanceCount = $balanceSql->rowCount();

                                                    // echo "x==1 = balanceCount" . $balanceCount . "<br>";
                                                    // echo "x==1 = paid_amount" . $paid_amount . "<br>";

                                                    if ($balanceCount > 0) {
                                                        $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);

                                                        foreach ($balanceRows as $balanceRows) {
                                                            $m_balance = (float) $balanceRows['balance'];

                                                            if (round($m_balance, 2) >= round($paid_amount, 2)) {

                                                                $monthly_balance = $m_balance - $paid_amount;
                                                                $monthly_amount = $paid_amount;

                                                                try {
                                                                    echo "9";

                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $member_id,
                                                                        ':referenceDate' => $referenceDate,
                                                                        ':referenceNumber' => $referenceNumber,
                                                                        ':payment_of' => $payment_date,
                                                                        ':method' =>  $method,
                                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                                        ':installment_id' => $_GET['action'],
                                                                        ':amount' => $monthly_amount,
                                                                        ':type' => "installment",
                                                                        ':balance' => $monthly_balance,
                                                                        ':taken_by' => $_SESSION['staff_id'],
                                                                        ':agent_id' => $_SESSION['agent_id'],
                                                                        ':payment_master_id' => $payment_master_id
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }

                                                                $total_balance = +$total_balance - $monthly_amount;
                                                                $principleBalance = +$principleBalance - $monthly_amount;
                                                                $paid_amount = +$paid_amount - $monthly_amount;

                                                                try {
                                                                    $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':balance' => $total_balance,
                                                                        ':next_due_date' => $payment_date,
                                                                        ':installment' => $_GET['action']
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }
                                                                // echo "<hr>";
                                                                // echo "1<br>";
                                                                // echo "months" . $x . "<br>";
                                                                // echo "paid_amount" . $paid_amount . "<br>";
                                                                // echo "payment_date" . $payment_date . "<br>";
                                                                // echo "monthly_balance" . $monthly_balance . "<br>";
                                                                // echo "monthly_amount" . $monthly_amount . "<br>";
                                                                // echo "total_balance" . $total_balance . "<br>";
                                                                // echo "principleBalance" . $principleBalance . "<br>";
                                                                // echo "<hr>";
                                                            } else {

                                                                $monthly_balance = 0;
                                                                $monthly_amount = $m_balance;

                                                                try {
                                                                    echo "10";
                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $member_id,
                                                                        ':referenceDate' => $referenceDate,
                                                                        ':referenceNumber' => $referenceNumber,
                                                                        ':payment_of' => $payment_date,
                                                                        ':method' =>  $method,
                                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                                        ':installment_id' => $_GET['action'],
                                                                        ':amount' => $monthly_amount,
                                                                        ':type' => "installment",
                                                                        ':balance' => $monthly_balance,
                                                                        ':taken_by' => $_SESSION['staff_id'],
                                                                        ':agent_id' => $_SESSION['agent_id'],
                                                                        ':payment_master_id' => $payment_master_id
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }

                                                                $total_balance = +$total_balance - $monthly_amount;
                                                                $principleBalance = +$principleBalance - $monthly_amount;
                                                                $paid_amount = +$paid_amount - $monthly_amount;

                                                                try {
                                                                    $date =  strtotime("+1 months", strtotime($payment_date));
                                                                    $next_due_date = date('Y-m-d H:i:s', $date);

                                                                    $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':balance' => $total_balance,
                                                                        ':next_due_date' => $next_due_date,
                                                                        ':installment' => $_GET['action']
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }
                                                                // echo "<hr>";
                                                                // echo "2<br>";
                                                                // echo "months" . $x . "<br>";
                                                                // echo "paid_amount" . $paid_amount . "<br>";
                                                                // echo "payment_date" . $payment_date . "<br>";
                                                                // echo "monthly_balance" . $monthly_balance . "<br>";
                                                                // echo "monthly_amount" . $monthly_amount . "<br>";
                                                                // echo "total_balance" . $total_balance . "<br>";
                                                                // echo "principleBalance" . $principleBalance . "<br>";
                                                                // echo "<hr>";
                                                            }
                                                        }
                                                    } else if (round($principleBalance, 2) ==  round($paid_amount, 2)) {

                                                        $monthly_balance = 0;
                                                        $monthly_amount = $paid_amount;

                                                        try {
                                                            echo "11";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "final",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                        $total_balance = 0;
                                                        $principleBalance = +$principleBalance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;

                                                        try {
                                                            $date =  strtotime("+1 months", strtotime($payment_date));
                                                            $next_due_date = date('Y-m-d H:i:s', $date);

                                                            $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':balance' => $total_balance,
                                                                ':next_due_date' => $next_due_date,
                                                                ':installment' => $_GET['action']
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                        // echo "<hr>";
                                                        // echo "3<br>";
                                                        // echo "months" . $x . "<br>";
                                                        // echo "paid_amount" . $paid_amount . "<br>";
                                                        // echo "monthly_balance" . $monthly_balance . "<br>";
                                                        // echo "monthly_amount" . $monthly_amount . "<br>";
                                                        // echo "total_balance" . $total_balance . "<br>";
                                                        // echo "principleBalance" . $principleBalance . "<br>";
                                                        // echo "<hr>";
                                                    } else if (round($monthly_payment, 2) >= round($paid_amount, 2)) {

                                                        $monthly_balance = $monthly_payment - $paid_amount;
                                                        $monthly_amount = $paid_amount;

                                                        try {
                                                            echo "12";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $principleBalance = +$principleBalance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;

                                                        try {
                                                            $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':balance' => $total_balance,
                                                                ':next_due_date' => $payment_date,
                                                                ':installment' => $_GET['action']
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                        // echo "<hr>";
                                                        // echo "4<br>";
                                                        // echo "months" . $x . "<br>";
                                                        // echo "paid_amount" . $paid_amount . "<br>";
                                                        // echo "payment_date" . $payment_date . "<br>";
                                                        // echo "monthly_balance" . $monthly_balance . "<br>";
                                                        // echo "monthly_amount" . $monthly_amount . "<br>";
                                                        // echo "total_balance" . $total_balance . "<br>";
                                                        // echo "principleBalance" . $principleBalance . "<br>";
                                                        // echo "<hr>";
                                                    } else {

                                                        $monthly_balance = 0;
                                                        $monthly_amount = $monthly_payment;

                                                        try {
                                                            echo "13";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $principleBalance = +$principleBalance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;

                                                        try {
                                                            $date =  strtotime("+1 months", strtotime($payment_date));
                                                            $next_due_date = date('Y-m-d H:i:s', $date);

                                                            $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':balance' => $total_balance,
                                                                ':next_due_date' => $next_due_date,
                                                                ':installment' => $_GET['action']
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        // echo "<hr>";
                                                        // echo "5<br>";
                                                        // echo "months" . $x . "<br>";
                                                        // echo "paid_amount" . $paid_amount . "<br>";
                                                        // echo "payment_date" . $payment_date . "<br>";
                                                        // echo "monthly_balance" . $monthly_balance . "<br>";
                                                        // echo "monthly_amount" . $monthly_amount . "<br>";

                                                        // echo "total_balance" . $total_balance . "<br>";
                                                        // echo "principleBalance" . $principleBalance . "<br>";
                                                        // echo "<hr>";
                                                    }
                                                } else {
                                                    echo "payment_date" . $payment_date . "<br>";

                                                    $payment_date =  strtotime("+" . ($x + 1) . " months", strtotime($instalRows['next_due_date']));
                                                    $payment_date = date('y-m-d', $payment_date);

                                                    echo "payment_date_new" . $payment_date . "<br>";


                                                    $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0 ORDER BY id DESC LIMIT 1";
                                                    $balanceSql = $db->prepare($balancePay);
                                                    $balanceSql->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $member_id,
                                                        ':payment_of' => $next_due_date
                                                    ));
                                                    $balanceCount = $balanceSql->rowCount();

                                                    if ($balanceCount > 0) {
                                                        $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);

                                                        foreach ($balanceRows as $balanceRows) {
                                                            $m_balance = (float) $balanceRows['balance'];

                                                            if (round($m_balance, 2) >= round($paid_amount, 2)) {

                                                                $monthly_balance = $m_balance - $paid_amount;
                                                                $monthly_amount = $paid_amount;

                                                                try {

                                                                    echo "14";

                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $member_id,
                                                                        ':referenceDate' => $referenceDate,
                                                                        ':referenceNumber' => $referenceNumber,
                                                                        ':payment_of' => $payment_date,
                                                                        ':method' =>  $method,
                                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                                        ':installment_id' => $_GET['action'],
                                                                        ':amount' => $monthly_amount,
                                                                        ':type' => "installment",
                                                                        ':balance' => $monthly_balance,
                                                                        ':taken_by' => $_SESSION['staff_id'],
                                                                        ':agent_id' => $_SESSION['agent_id'],
                                                                        ':payment_master_id' => $payment_master_id
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }

                                                                $total_balance = +$total_balance - $monthly_amount;
                                                                $principleBalance = +$principleBalance - $monthly_amount;
                                                                $paid_amount = +$paid_amount - $monthly_amount;

                                                                try {
                                                                    $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':balance' => $total_balance,
                                                                        ':next_due_date' => $payment_date,
                                                                        ':installment' => $_GET['action']
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }
                                                            } else {

                                                                $monthly_balance = 0;
                                                                $monthly_amount = $m_balance;

                                                                try {
                                                                    echo "15";
                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $member_id,
                                                                        ':referenceDate' => $referenceDate,
                                                                        ':referenceNumber' => $referenceNumber,
                                                                        ':payment_of' => $payment_date,
                                                                        ':method' =>  $method,
                                                                        ':payment_date' => date('Y-m-d H:i:s'),
                                                                        ':installment_id' => $_GET['action'],
                                                                        ':amount' => $monthly_amount,
                                                                        ':type' => "installment",
                                                                        ':balance' => $monthly_balance,
                                                                        ':taken_by' => $_SESSION['staff_id'],
                                                                        ':agent_id' => $_SESSION['agent_id'],
                                                                        ':payment_master_id' => $payment_master_id
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }

                                                                $total_balance = +$total_balance - $monthly_amount;
                                                                $principleBalance = +$principleBalance - $monthly_amount;
                                                                $paid_amount = +$paid_amount - $monthly_amount;

                                                                try {

                                                                    $date =  strtotime("+1 months", strtotime($payment_date));
                                                                    $next_due_date = date('Y-m-d H:i:s', $date);


                                                                    $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':balance' => $total_balance,
                                                                        ':next_due_date' => $next_due_date,
                                                                        ':installment' => $_GET['action']
                                                                    ));
                                                                } catch (PDOException $e) {
                                                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                                }
                                                            }
                                                        }
                                                    } else if (round($principleBalance, 2) ==  round($paid_amount, 2)) {

                                                        $monthly_balance = 0;
                                                        $monthly_amount = $paid_amount;

                                                        try {

                                                            echo "16";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "final",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = 0;
                                                        $principleBalance = +$principleBalance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;

                                                        try {
                                                            $date =  strtotime("+1 months", strtotime($payment_date));
                                                            $next_due_date = date('Y-m-d H:i:s', $date);


                                                            $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':balance' => $total_balance,
                                                                ':next_due_date' => $next_due_date,
                                                                ':installment' => $_GET['action']
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                    } else if (round($monthly_payment, 2) >= round($paid_amount, 2)) {

                                                        $payment_date =  strtotime("+" . ($x) . " months", strtotime($instalRows['next_due_date']));
                                                        $payment_date = date('y-m-d', $payment_date);

                                                        $monthly_balance = $monthly_payment - $paid_amount;
                                                        $monthly_amount = $paid_amount;

                                                        try {
                                                            echo "17";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";

                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }

                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $principleBalance = +$principleBalance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;

                                                        try {
                                                            $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':balance' => $total_balance,
                                                                ':next_due_date' => $payment_date,
                                                                ':installment' => $_GET['action']
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                    } else {

                                                        $monthly_balance = 0;
                                                        $monthly_amount = $monthly_payment;

                                                        try {

                                                            echo "18";
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";

                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $member_id,
                                                                ':referenceDate' => $referenceDate,
                                                                ':referenceNumber' => $referenceNumber,
                                                                ':payment_of' => $payment_date,
                                                                ':method' =>  $method,
                                                                ':payment_date' => date('Y-m-d H:i:s'),
                                                                ':installment_id' => $_GET['action'],
                                                                ':amount' => $monthly_amount,
                                                                ':type' => "installment",
                                                                ':balance' => $monthly_balance,
                                                                ':taken_by' => $_SESSION['staff_id'],
                                                                ':agent_id' => $_SESSION['agent_id'],
                                                                ':payment_master_id' => $payment_master_id
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                        $total_balance = +$total_balance - $monthly_amount;
                                                        $principleBalance = +$principleBalance - $monthly_amount;
                                                        $paid_amount = +$paid_amount - $monthly_amount;

                                                        try {

                                                            $date =  strtotime("+1 months", strtotime($payment_date));
                                                            $next_due_date = date('Y-m-d H:i:s', $date);

                                                            $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':balance' => $total_balance,
                                                                ':next_due_date' => $next_due_date,
                                                                ':installment' => $_GET['action']
                                                            ));
                                                        } catch (PDOException $e) {
                                                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }

                                $payMasterQuery = "UPDATE payment_master SET balance=:balance WHERE id=:payment_master_id";
                                $payMasterSql = $db->prepare($payMasterQuery);
                                $payMasterSql->execute(array(
                                    ':balance' => $principleBalance == 0 ? 0 : ((float)$instalRows['balance'] - (float)$_POST['amount']),
                                    ':payment_master_id' => $payment_master_id
                                ));


                                echo "<div class='alert-box success'>Paid Successfully</div>";
                                echo "<script>window.history.go(-2);</script>";
                            }
                            $_SESSION['key'] = mt_rand(1, 1000);
                            ?>

                            <form action="" method="post" onsubmit="return validateForm();">
                                <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">

                                <div class="large-12 panel columns">
                                    <fieldset style="color: blue">
                                        <legend>Payment Details:</legend>

                                        <div class="large-12 columns">
                                            <label for="">Payment Date:</label>
                                            <input type="text" name="payment_date" id="payment_date">
                                        </div>
                                        <div class="large-12 columns">
                                            <label for="">Amount:</label>
                                            <input type="text" name="amount" id="amount">
                                        </div>
                                        <div class="large-12 columns">
                                            <label for="">Payment Method:</label>
                                            <select name="method" id="method">
                                                <option value="">Select</option>
                                                <option value="cash">Cash</option>
                                                <option value="cheque">Cheque</option>
                                                <option value="card">Card</option>
                                                <option value="banktransfer">Bank Transfer</option>
                                                <option value="corporate">Corporate</option>
                                                <option value="exchange">Exchange</option>
                                                <option value="productChange">Product Change</option>
                                            </select>
                                            <div id="chequeDiv" style="display:none;">
                                                <br>
                                                <label for="">Cheque #:</label>
                                                <input type="text" name="referenceNumberCheque" id="referenceNumberCheque">
                                                <hr>
                                                <label for="">Cheque Date:</label>
                                                <input type="text" name="referenceDateCheque" id="referenceDateCheque">
                                                <hr>
                                                <span style="color:red;  font-size:x-small">Note: Plesae enter the correct cheque date, number and bank, that shows in cheque leaf...!</span>
                                            </div>
                                            <div id="banktransferDiv" style="display:none;">
                                                <br>
                                                <label for="">BLAZ #:</label>
                                                <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer">
                                                <hr>
                                                <label for="">Slip Date:</label>
                                                <input type="text" name="referenceDateTransfer" id="referenceDateTransfer">
                                                <hr>
                                                <span style="color:red; font-size:x-small">Note: Plesae enter the correct slip date and BLAZ number, that shows in transfer slip...!</span>
                                            </div>
                                            <div id="corporateDiv" style="display:none;">
                                                <br>
                                                <label for="">Deal #:</label>
                                                <input type="text" name="referenceNumberCorporate" id="referenceNumberCorporate">
                                                <hr>
                                                <label for="">Deal Date:</label>
                                                <input type="text" name="referenceDateCorporate" id="referenceDateCorporate">
                                                <hr>
                                                <span style="color:red; font-size:x-small">Note: Plesae enter the correct payment advice date and DEAL, that shows in paymeny advice...!</span>
                                            </div>
                                        </div>
                                    </fieldset>

                                    <div class="large-12 columns">
                                        <div class="panel" id="info-box"></div>
                                        <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                                        <button name="submit" id="sbtn" class="success button">Pay</button>
                                    </div>
                                </div>
                            </form>
        <?php

                        }
                    }
                } catch (PDOException $e) {
                    echo "<div class='label alert radius'>Db Error</div>";
                }
            }
        }
        ?>
    </div>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    $(function() {
        $('*[name=payment_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=referenceDateCheque]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=referenceDateTransfer]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=referenceDateCorporate]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });

        $('#amount').mask("###0.00", {
            reverse: true
        });
    });

    function validateForm() {

        var amount = Number($("#amount").val());
        var method = $("#method").val();
        var referenceNumberCheque = $("#referenceNumberCheque").val();
        var referenceDateCheque = $("#referenceDateCheque").val();
        var referenceNumberTransfer = $("#referenceNumberTransfer").val();
        var referenceDateTransfer = $("#referenceDateTransfer").val();
        var referenceNumberCorporate = $("#referenceNumberCorporate").val();
        var referenceDateCorporate = $("#referenceDateCorporate").val();

        if (amount == "" || amount == 0) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter amount...!</span>");
            return false;
        } else if (method == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please select payment method...!</span>");
            return false;
        } else if (method == "cheque" && referenceNumberCheque == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter cheque #...!</span>");
            return false;
        } else if (method == "cheque" && referenceDateCheque == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter cheque date...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceNumberTransfer == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter slip #...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceDateTransfer == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter slip date...!</span>");
            return false;
        } else if (method == "corporate" && referenceNumberCorporate == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter deal #...!</span>");
            return false;
        } else if (method == "corporate" && referenceDateCorporate == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter deal date...!</span>");
            return false;
        } else {
            return true;
        }
    }

    $("#method").on('change', function() {
        $("#chequeDiv").hide();
        $("#banktransferDiv").hide();
        $("#corporateDiv").hide();

        var method = $(this).val();
        if (method == 'cheque') {
            $("#chequeDiv").show();
        }
        if (method == 'banktransfer') {
            $("#banktransferDiv").show();
        }
        if (method == 'corporate') {
            $("#corporateDiv").show();
        }
    });
</script>