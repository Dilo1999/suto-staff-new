<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}
?>
<div class="row">
    <div class="large-12 columns">
        <h4><i class="fa fa-motorcycle"></i>Payment</h4>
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

                    $row = $memberSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($row as $row) {

                        if (isset($_GET['action'])) {

                            $sql = "SELECT * FROM installments WHERE id=:installment_id LIMIT 1";
                            $query = $db->prepare($sql);
                            $query->execute(array(':installment_id' => $_GET['action']));
                            $rows1 = $query->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($rows1 as $rows1) {

                                $product_id = (int) ($rows1['product_id']);
                                $user = (int) ($rows1['user']);
                                $total_balance = (float) ($rows1['balance']);
                                $monthly_payment = (float) ($rows1['monthly_payment']);
                                $sale_price = (float)($row['sale_price']);
                                $min_advance = (float)($row['min_advance']);
                                $max_discount = (float)($row['max_discount']);
                                $installment_duration = (int) $row['installment_duration'];
                                $principleAmount = $sale_price - $max_discount - $min_advance;
                                $installmentCharge = 0;

                                if ($installment_duration > 6) {

                                    $installmentCharge = $principleAmount * 0.025;
                                }

                                $totalInstallmentCharge = $installmentCharge * $installment_duration;
                                $finalPrice = $totalInstallmentCharge + $principleAmount;
                                $monthlyPaymentFinal = $finalPrice / $installment_duration;

                                $installmentPaidTotal = 0;
                                $principlePaidTotal = 0;

                                $payQuery = "SELECT SUM(amount) as paidPrinciple FROM payments WHERE type='installment' AND installment_id=:installment_id GROUP BY payment_of";
                                $paySql = $db->prepare($payQuery);
                                $paySql->execute(array(':installment_id' => $_GET['action']));
                                $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($payRows as $payRows) {
                                    $installmentPaidTotal += (float) $payRows['paidPrinciple'];
                                    $principlePaidTotal += (float) $payRows['paidPrinciple'] - $installmentCharge;
                                }

                                $installmentBalance =  $finalPrice - $installmentPaidTotal;
                                $principleBalance =  $principleAmount - $principlePaidTotal;
                                echo "<input type='hidden' name='principleBalance' id='principleBalance' value='" . $principleBalance . "'>";

                                // echo "principleAmount : " . $principleAmount . "<br>";
                                // echo "totalInstallmentCharge : " . $totalInstallmentCharge . "<br>";
                                // echo "finalPrice : " . $finalPrice . "<br>";
                                // echo "monthly Financial : " . $installmentCharge . "<br>";
                                // echo "monthly Principle : " . $principleAmount / $installment_duration . "<br>";
                                // echo "monthly Total : " . $monthlyPaymentFinal . "<br>";
                                // echo "principle Paid : " . $principlePaidTotal . "<br>";
                                // echo "total Balance : " . $total_balance . "<br>";
                                // echo "principle Balance : " . $principleBalance . "<br>";

                                echo "<div class='large-4 columns label success'><h5>PRINCIPLE TOTAL : " . number_format($principleAmount, 2) . "</h5></div>";
                                echo "<div class='large-4 columns label success'><h5>PRINCIPLE PAID : " . number_format($principlePaidTotal, 2) . "</h5></div>";
                                echo "<div class='large-4 columns label success'><h5>PRINCIPLE BALANCE : " . number_format($principleBalance, 2) . "</h5></div>";

                                echo "<div class='large-4 columns label success'><h5>INSTALLMENT TOTAL : " . number_format($finalPrice, 2) . "</h5></div>";
                                echo "<div class='large-4 columns label success'><h5>INSTALLMENT PAID : " . number_format($installmentPaidTotal, 2) . "</h5></div>";
                                echo "<div class='large-4 columns label success'><h5>INSTALLMENT BALANCE : " . number_format($installmentBalance, 2) . "</h5></div>";

                                if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {

                                    $paid_amount = (float) ($_POST['amount']);
                                    $current_due_date = ($_POST['current_due_date']);
                                    $next_due_date = ($_POST['next_due_date']);
                                    $method = ($_POST['method']);
                                    $referenceDateCheque = ($_POST['referenceDateCheque']);
                                    $referenceNumberCheque = ($_POST['referenceNumberCheque']);
                                    $referenceDateTransfer = ($_POST['referenceDateTransfer']);
                                    $referenceNumberTransfer = ($_POST['referenceNumberTransfer']);
                                    $referenceDateCorporate = ($_POST['referenceDateCorporate']);
                                    $referenceNumberCorporate = ($_POST['referenceNumberCorporate']);

                                    $due_balance = 0;
                                    $monthly_balance = 0;
                                    $monthly_amount = 0;

                                    $master_type = 'normal';

                                    $paidMonthsQuery = "SELECT count(*) as months FROM payments WHERE type='installment' AND installment_id=:installment_id AND balance = 0";
                                    $paidMonthsSql = $db->prepare($paidMonthsQuery);
                                    $paidMonthsSql->execute(array(':installment_id' => $_GET['action']));
                                    $paidMonthsRows = $paidMonthsSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($paidMonthsRows as $paidMonthsRows) {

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

                                        //Payment Master Table
                                        $sql = "INSERT into payment_master(product, user, referenceDate,referenceNumber,agent_id,taken_by, type, method,payment_date,installment_id,amount) 
                                        VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by, :type, :method,:payment_date,:installment_id,:amount)";

                                        $q = $db->prepare($sql);
                                        $q->execute(array(
                                            ':product' => $product_id,
                                            ':user' => $user,
                                            ':referenceDate' => $referenceDate,
                                            ':referenceNumber' => $referenceNumber,
                                            ':type' =>  $master_type,
                                            ':method' =>  $method,
                                            ':payment_date' => date('Y-m-d H:i:s'),
                                            ':installment_id' => $_GET['action'],
                                            ':amount' => $paid_amount,
                                            ':taken_by' => $_SESSION['staff_id'],
                                            ':agent_id' => $_SESSION['agent_id']
                                        ));
                                        $payment_master_id = $db->lastInsertId();
                                        //Payment Master Table

                                        $pending_duration  = $installment_duration - (float) ($paidMonthsRows['months']);

                                        for ($x = 1; $x <= $pending_duration; $x++) {

                                            if ($principleBalance > 0 &&  $paid_amount > 0) {

                                                if ($x == 1) {
                                                    // echo "x==1";
                                                    $payment_date = strtotime($current_due_date);
                                                    $payment_date = date('y-m-d', $payment_date);
                                                    // echo "payment_date" . $payment_date . "<br>";
                                                    // echo "next_due_date" . $next_due_date . "<br>";
                                                    $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0 ORDER BY id DESC LIMIT 1";
                                                    $balanceSql = $db->prepare($balancePay);
                                                    $balanceSql->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $user,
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
                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $user,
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
                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                      VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $user,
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

                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $user,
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
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                              VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $user,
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
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                              VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $user,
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
                                                    // echo "x>1";
                                                    // echo "payment_date" . $payment_date . "<br>";
                                                    // echo "next_due_date" . $next_due_date . "<br>";

                                                    $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0 ORDER BY id DESC LIMIT 1";
                                                    $balanceSql = $db->prepare($balancePay);
                                                    $balanceSql->execute(array(
                                                        ':product' => $product_id,
                                                        ':user' => $user,
                                                        ':payment_of' => $next_due_date
                                                    ));
                                                    $balanceCount = $balanceSql->rowCount();

                                                    // echo "x>1 = balanceCount" . $balanceCount . "<br>";
                                                    // echo "x>1 = paid_amount" . $paid_amount . "<br>";
                                                    // echo "x>1 = monthly_payment" . $monthly_payment . "<br>";
                                                    // echo "x>1 = principleBalance" . $principleBalance . "<br>";
                                                    // echo "x>1 = Check" . (round($monthly_payment, 2) >= round($paid_amount, 2)) . "<br>";

                                                    if ($balanceCount > 0) {
                                                        $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);

                                                        foreach ($balanceRows as $balanceRows) {
                                                            $m_balance = (float) $balanceRows['balance'];

                                                            if (round($m_balance, 2) >= round($paid_amount, 2)) {

                                                                $date =  strtotime("+" . ($x - 1) . " months", strtotime($payment_date));
                                                                $payment_date = date('Y-m-d H:i:s', $date);

                                                                $monthly_balance = $m_balance - $paid_amount;
                                                                $monthly_amount = $paid_amount;

                                                                try {
                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                      VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $user,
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
                                                                // echo "6<br>";
                                                                // echo "months" . $x . "<br>";
                                                                // echo "paid_amount" . $paid_amount . "<br>";
                                                                // echo "payment_date" . $payment_date . "<br>";
                                                                // echo "monthly_balance" . $monthly_balance . "<br>";
                                                                // echo "monthly_amount" . $monthly_amount . "<br>";
                                                                // echo "total_balance" . $total_balance . "<br>";
                                                                // echo "principleBalance" . $principleBalance . "<br>";
                                                                // echo "<hr>";
                                                            } else {

                                                                $date =  strtotime("+" . ($x - 1) . " months", strtotime($payment_date));
                                                                $payment_date = date('Y-m-d H:i:s', $date);

                                                                $monthly_balance = 0;
                                                                $monthly_amount = $m_balance;

                                                                try {

                                                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                                      VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                                    $q = $db->prepare($sql);
                                                                    $q->execute(array(
                                                                        ':product' => $product_id,
                                                                        ':user' => $user,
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
                                                                // echo "7<br>";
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

                                                        $date =  strtotime("+" . ($x - 1) . " months", strtotime($payment_date));
                                                        $payment_date = date('Y-m-d H:i:s', $date);

                                                        $monthly_balance = 0;
                                                        $monthly_amount = $paid_amount;

                                                        try {

                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                              VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $user,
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
                                                        // echo "8<br>";
                                                        // echo "months" . $x . "<br>";
                                                        // echo "paid_amount" . $paid_amount . "<br>";
                                                        // echo "payment_date" . $payment_date . "<br>";
                                                        // echo "monthly_balance" . $monthly_balance . "<br>";
                                                        // echo "monthly_amount" . $monthly_amount . "<br>";
                                                        // echo "total_balance" . $total_balance . "<br>";
                                                        // echo "principleBalance" . $principleBalance . "<br>";
                                                        // echo "<hr>";
                                                    } else if (round($monthly_payment, 2) >= round($paid_amount, 2)) {

                                                        $date =  strtotime("+1 months", strtotime($payment_date));
                                                        $payment_date = date('Y-m-d H:i:s', $date);

                                                        $monthly_balance = $monthly_payment - $paid_amount;
                                                        $monthly_amount = $paid_amount;

                                                        try {
                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                             VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $user,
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
                                                        // echo "9<br>";
                                                        // echo "months" . $x . "<br>";
                                                        // echo "paid_amount" . $paid_amount . "<br>";
                                                        // echo "payment_date" . $payment_date . "<br>";
                                                        // echo "monthly_balance" . $monthly_balance . "<br>";
                                                        // echo "monthly_amount" . $monthly_amount . "<br>";
                                                        // echo "total_balance" . $total_balance . "<br>";
                                                        // echo "principleBalance" . $principleBalance . "<br>";
                                                        // echo "<hr>";
                                                    } else {
                                                        $date =  strtotime("+1 months", strtotime($payment_date));
                                                        $payment_date = date('Y-m-d H:i:s', $date);

                                                        $monthly_balance = 0;
                                                        $monthly_amount = $monthly_payment;

                                                        try {

                                                            $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                              VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                            $q = $db->prepare($sql);
                                                            $q->execute(array(
                                                                ':product' => $product_id,
                                                                ':user' => $user,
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
                                                        // echo "10<br>";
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
                                            }
                                        }
                                    }
                                    echo "<div class='alert-box success'>Paid Successfully</div>";
                                    echo "<script>window.history.go(-2);</script>";
                                }
                                $_SESSION['key'] = mt_rand(1, 1000);
        ?>
                                <?php

                                $next_due_date = new DateTime($rows1['next_due_date']);
                                $nowDate = new DateTime();
                                // echo "nowDate" . ($nowDate->format('y-m-d')) . "<br>";
                                // echo "next_due_date" . ($next_due_date->format('y-m-d')) . "<br>";
                                // echo "check" . ($nowDate->format('y-m-d') > $next_due_date->format('y-m-d')) . "<br>";

                                if ($nowDate->format('y-m-d') > $next_due_date->format('y-m-d')) {
                                    echo "<script>window.location='" . $siteurl . "/staff/due/" . $_GET['id'] . "/" . $_GET['action'] . "';</script>";
                                }
                                ?>
                                <form action="" method="post" onsubmit="return validateForm();">
                                    <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">

                                    <div class="large-12 panel columns">
                                        <fieldset style="color: blue">
                                            <legend>Payment Details:</legend>

                                            <div class="large-12 columns">
                                                <div class="large-6 columns">
                                                    <label for="">Balance Principle:</label>
                                                    <input type="text" name="amount" id="amount" class="success" value="<?php echo $principleBalance; ?>">
                                                </div>
                                                <div class="large-6 columns">
                                                    <label for="">Current Due Date:</label>
                                                    <input type="text" readonly="true" name="current_due_date" value="<?php echo $rows1['next_due_date']; ?>">
                                                </div>
                                            </div>

                                            <div class="large-12 columns">
                                                <div class="large-6 columns">
                                                    <label for="">Payment Date:</label>
                                                    <input type="text" name="payment_date" class="datepicker">
                                                </div>
                                                <div class="large-6 columns">
                                                    <label for="">Next Due Date:</label>
                                                    <input type="text" readonly="true" name="next_due_date" value="<?php $date = strtotime("+1 months", strtotime($rows1['next_due_date']));
                                                                                                                    echo date('Y-m-d H:i:s', $date); ?>">
                                                </div>
                                            </div>
                                            <div class="large-12 columns">
                                                <div class="large-12 columns">
                                                    <label for="">Payment Method:</label>
                                                    <select name="method" id="method">
                                                        <option value="" selected>Select</option>
                                                        <option value="cash">Cash</option>
                                                        <option value="cheque">Cheque</option>
                                                        <option value="card">Card</option>
                                                        <option value="banktransfer">Bank Transfer</option>
                                                        <option value="corporate">Corporate</option>
                                                        <option value="exchange">Exchange</option>
                                                        <option value="productchange">Product Change</option>
                                                    </select>

                                                    <div id="chequeDiv" style="display:none;">
                                                        <label for="">Cheque #:</label>
                                                        <input type="text" name="referenceNumberCheque" id="referenceNumberCheque">
                                                        <hr>
                                                        <label for="">Cheque Date:</label>
                                                        <input type="text" name="referenceDateCheque" id="referenceDateCheque">
                                                        <hr>
                                                        <span style="color:red;  font-size:x-small">Note: Plesae enter the correct cheque date, number and bank, that shows in cheque leaf...!</span>
                                                    </div>
                                                    <div id="banktransferDiv" style="display:none;">
                                                        <label for="">BLAZ #:</label>
                                                        <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer">
                                                        <hr>
                                                        <label for="">Slip Date:</label>
                                                        <input type="text" name="referenceDateTransfer" id="referenceDateTransfer">
                                                        <hr>
                                                        <span style="color:red; font-size:x-small">Note: Plesae enter the correct slip date and BLAZ number, that shows in transfer slip...!</span>
                                                    </div>
                                                    <div id="corporateDiv" style="display:none;">
                                                        <label for="">Deal #:</label>
                                                        <input type="text" name="referenceNumberCorporate" id="referenceNumberCorporate">
                                                        <hr>
                                                        <label for="">Deal Date:</label>
                                                        <input type="text" name="referenceDateCorporate" id="referenceDateCorporate">
                                                        <hr>
                                                        <span style="color:red; font-size:x-small">Note: Plesae enter the correct payment advice date and DEAL, that shows in paymeny advice...!</span>
                                                    </div>
                                                </div>
                                            </div>


                                            <div class="large-12 columns">
                                                <div class="large-12 columns">
                                                    <div class="panel" id="info-box"></div>
                                                    <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                                                    <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                                                    <button name="submit" id="sbtn" class="success button">Process</button>
                                                </div>
                                            </div>
                                        </fieldset>
                                    </div>
            <?php
                            }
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
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
    $(function() {
        $('*[name=payment_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=current_due_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=next_due_date]').appendDtpicker({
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
    });

    function validateForm() {
        var principleBalance = Number($("#principleBalance").val());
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
        } else if (amount > principleBalance) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>" + amount + " bigger than the principle balance(" + principleBalance + ")...!</span>");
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