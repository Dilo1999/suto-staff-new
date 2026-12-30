<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}
?>
<div class="row">
    <div class="large-12 columns">
        <h4><i class="fa fa-motorcycle"></i>Due Payment</h4>

        <?php

        $sql = "SELECT * FROM installments WHERE id=:installment LIMIT 1";
        $q = $db->prepare($sql);
        $q->execute(array(':installment' => $_GET['action']));
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $dueBalance = 0;
            $monthlyBalance = 0;

            $product = $row['product_id'];
            $user = $row['user'];

            $monthly_payment = (float) $row['monthly_payment'];
            $total_balance = (float) $row['balance'];
            $fine_days = (int) count_days(strtotime($row['next_due_date']), strtotime(date('Y-m-d H:i:s')));
            $fine_amount = $fine_days * 50;
            $next_due_date = new DateTime($row['next_due_date']);
            $nowDate = new DateTime();

            $interval = $nowDate->diff($next_due_date);
            $due_months = $interval->format('%m months') == 0 ? 1 : $interval->format('%m months');
            $dueBalance = $due_months * (float) $row['monthly_payment'];

            $payQuery = "SELECT COUNT(DISTINCT id) AS paidMonths, sum(paid) as paidPrinciple, type 
		    FROM (SELECT id, sum(amount) as paid, type FROM payments WHERE (type='installment' || type ='final') AND installment_id=:installment_id GROUP BY payment_of ORDER BY payment_of) x 
		    GROUP BY x.id";

            $paySql = $db->prepare($payQuery);
            $paySql->execute(array(':installment_id' => $_GET['action']));
            $payCount = $paySql->rowCount();
            if ($payCount > 0) {

                $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($payRows as $payRows) {
                    $monthlyBalance += (float) $row['monthly_payment'] - (float) $payRows['paidPrinciple'];
                }
            }

            $due_total = $dueBalance +  $monthlyBalance;

            $memberQuery = "SELECT mem.*, pro.name as model, pro.engine_no
            FROM members as mem
            JOIN products as pro on mem.product = pro.id            
            WHERE mem.id=:user";

            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute(array(':user' => $user));
            $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memberRows as $memberRows) {

                $monthly_payment = (float) ($row['monthly_payment']);
                $installment_duration = (int) $row['duration'];

                $sale_price = (float)($memberRows['sale_price']);
                $min_advance = (float)($memberRows['min_advance']);
                $max_discount = (float)($memberRows['max_discount']);

                $principleAmount = $sale_price - $max_discount - $min_advance;
                $installmentPaidTotal = 0;
                $principleAmount = $sale_price - $max_discount - $min_advance;

                $installmentCharge = 0;
                if ($memberRows['financial_charge'] == 'yes') {
                    $installmentCharge = $principleAmount * 0.025;
                }

                $totalInstallmentCharge = $installmentCharge * $installment_duration;
                $finalPrice = $totalInstallmentCharge + $principleAmount;


                $payQuery = "SELECT SUM(amount) as paidPrinciple FROM payments WHERE type='installment' AND installment_id=:installment_id GROUP BY payment_of";
                $paySql = $db->prepare($payQuery);
                $paySql->execute(array(':installment_id' => $_GET['action']));
                $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($payRows as $payRows) {
                    $installmentPaidTotal += (float) $payRows['paidPrinciple'];
                }

                $installmentBalance =  $finalPrice - $installmentPaidTotal;


                echo "<div class='large-3 columns label success'><h5>CUSTOMER : " . $memberRows['fullname'] . "</h5></div>";
                echo "<div class='large-3 columns label success'><h5>PRODUCT : {$memberRows['model']} - {$memberRows['engine_no']}</h5></div>";
                echo "<div class='large-3 columns label success'><h5>DURATION : " . $installment_duration . "</h5></div>";
                echo "<div class='large-3 columns label success'><h5>CURRENT DUE DATE : " . $next_due_date->format('y-m-d') . "</h5></div>";

                echo "<div class='large-3 columns label success'><h5>INSTALLMENT TOTAL : " . number_format($finalPrice, 2) . "</h5></div>";
                echo "<div class='large-3 columns label success'><h5>INSTALLMENT PAID : " . number_format($installmentPaidTotal, 2) . "</h5></div>";
                echo "<div class='large-3 columns label success'><h5>INSTALLMENT BALANCE : " . number_format($installmentBalance, 2) . "</h5></div>";
                echo "<div class='large-3 columns label success'><h5>DUE BALANCE : " . number_format($due_total, 2) . "</h5></div>";
                echo "<div class='clr clearing'></div>";
            }


            if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {
                $paid_amount = (float)$_POST['due'];
                $access_amount = 0;
                $payment_date = "";
                $monthly_amount = 0;
                $monthly_balance = 0;

                $method = ($_POST['method']);
                $referenceDateCheque = ($_POST['referenceDateCheque']);
                $referenceNumberCheque = ($_POST['referenceNumberCheque']);
                $referenceDateTransfer = ($_POST['referenceDateTransfer']);
                $referenceNumberTransfer = ($_POST['referenceNumberTransfer']);
                $referenceDateCorporate = ($_POST['referenceDateCorporate']);
                $referenceNumberCorporate = ($_POST['referenceNumberCorporate']);

                if ((float)$paid_amount > (float)$due_total) {
                    echo "<div class='alert-box alert'>The Amount " . $paid_amount . " bigger than the due total(" . $due_total . ")...!</div>";
                } else {

                    //Payment Master Table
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

                    $sql = "INSERT into payment_master(product, user, referenceDate,referenceNumber,agent_id,taken_by, type, method,payment_date,installment_id,amount) 
                     VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by, :type, :method,:payment_date,:installment_id,:amount)";

                    $q = $db->prepare($sql);
                    $q->execute(array(
                        ':product' => $product,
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

                    for ($x = 1; $x <= $due_months; $x++) {

                        if (round($due_total, 2) > 0 &&  round($paid_amount, 2) > 0) {

                            if ($x == 1) {
                                $payment_date = strtotime($row['next_due_date']);
                                $payment_date = date('y-m-d', $payment_date);

                                $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0";
                                $balanceSql = $db->prepare($balancePay);
                                $balanceSql->execute(array(
                                    ':product' => $product,
                                    ':user' => $user,
                                    ':payment_of' => $payment_date
                                ));
                                $balanceCount = $balanceSql->rowCount();

                                if ($balanceCount > 0) {
                                    $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($balanceRows as $balanceRows) {
                                        $balance = (float) $balanceRows['balance'];

                                        if (round($balance, 2) >= round($paid_amount, 2)) {
                                            echo "5";
                                            echo  "balance" . $balance . "";

                                            $monthly_balance = $balance - $paid_amount;
                                            $monthly_amount = $paid_amount;

                                            try {

                                                $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                $q = $db->prepare($sql);
                                                $q->execute(array(
                                                    ':product' => $product,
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
                                            $paid_amount = +$paid_amount - $monthly_amount;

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
                                            echo "6";
                                            echo  "balance" . $balance . "";

                                            $monthly_balance = 0;
                                            $monthly_amount = $balance;
                                            try {

                                                $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                $q = $db->prepare($sql);
                                                $q->execute(array(
                                                    ':product' => $product,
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
                                            $paid_amount = +$paid_amount - $monthly_amount;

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
                                    echo "7";
                                    $monthly_balance = $monthly_payment - $paid_amount;
                                    $monthly_amount = $paid_amount;

                                    try {

                                        $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                        $q = $db->prepare($sql);
                                        $q->execute(array(
                                            ':product' => $product,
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
                                    $paid_amount = +$paid_amount - $monthly_amount;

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
                                    echo "8";
                                    $monthly_balance = 0;
                                    $monthly_amount = $monthly_payment;
                                    try {

                                        $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                        $q = $db->prepare($sql);
                                        $q->execute(array(
                                            ':product' => $product,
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
                                    $paid_amount = +$paid_amount - $monthly_amount;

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
                                echo "access_amount" . $access_amount . "<br>";
                                $payment_date =  strtotime("+" . ($x - 1) . " months", strtotime($row['next_due_date']));
                                $payment_date = date('y-m-d', $payment_date);

                                $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0";
                                $balanceSql = $db->prepare($balancePay);
                                $balanceSql->execute(array(
                                    ':product' => $product,
                                    ':user' => $user,
                                    ':payment_of' => $payment_date
                                ));
                                $balanceCount = $balanceSql->rowCount();

                                if ($balanceCount > 0) {
                                    $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);

                                    foreach ($balanceRows as $balanceRows) {
                                        $balance = (float) $balanceRows['balance'];

                                        if (round($balance, 2) >= round($paid_amount, 2)) {
                                            echo "9";
                                            $monthly_balance = $balance - $paid_amount;
                                            $monthly_amount = $paid_amount;

                                            try {

                                                $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                $q = $db->prepare($sql);
                                                $q->execute(array(
                                                    ':product' => $product,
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
                                            $paid_amount = +$paid_amount - $monthly_amount;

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
                                            echo "10";
                                            $monthly_balance = 0;
                                            $monthly_amount = $balance;
                                            try {

                                                $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                                $q = $db->prepare($sql);
                                                $q->execute(array(
                                                    ':product' => $product,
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
                                            $paid_amount = +$paid_amount - $monthly_amount;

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
                                } else if (round($monthly_payment, 2) >= round($access_amount, 2)) {
                                    echo "11";
                                    $monthly_balance = $monthly_payment - $access_amount;
                                    $monthly_amount = $access_amount;

                                    try {

                                        $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                        $q = $db->prepare($sql);
                                        $q->execute(array(
                                            ':product' => $product,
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
                                    $paid_amount = +$paid_amount - $monthly_amount;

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
                                    echo "12";
                                    $monthly_balance = 0;
                                    $monthly_amount = $monthly_payment;

                                    try {

                                        $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                            VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                        $q = $db->prepare($sql);
                                        $q->execute(array(
                                            ':product' => $product,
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
                                    $paid_amount = +$paid_amount - $monthly_amount;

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
                        }
                    }
                    echo "<div class='alert-box success'>Payments Settled Now</div>";
                    // echo "<script>window.history.go(-2);</script>";
                }
            }

        ?>
            <form action="" method="post" onsubmit="return validateForm();">
                <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">

                <div class="large-12 panel columns">
                    <fieldset style="color: blue">
                        <legend>Payment Details:</legend>

                        <div class="large-12 columns">
                            <!-- <div class="large-6 columns">
                                <label for="">Fine:</label>
                                <input type="text" name="fine" id="fine" value="0">
                            </div> -->
                            <div class="large-12 columns">
                                <label for="">Due (Pendig to pay = <?php echo $due_total; ?>):</label>
                                <input type="text" id="due" name="due" value="<?php echo $due_total; ?>">
                            </div>
                        </div>
                        <div class="large-12 columns">
                            <fieldset style="color: blue">
                                <label for="">Payment Method:</label>
                                <select name="method" id="method">
                                    <option value="">Select</option>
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
                            </fieldset>
                        </div>
                    </fieldset>

                    <div class="large-12 columns">
                        <div class="panel" id="info-box"></div>
                        <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                        <button name="submit" id="sbtn" class="success button">Pay</button>
                    </div>
                </div>
            <?php
        }
            ?>
    </div>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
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

    function validateForm() {

        var fine = Number($("#fine").val());
        var due = Number($("#due").val());
        var method = $("#method").val();
        var referenceNumberCheque = $("#referenceNumberCheque").val();
        var referenceDateCheque = $("#referenceDateCheque").val();
        var referenceNumberTransfer = $("#referenceNumberTransfer").val();
        var referenceDateTransfer = $("#referenceDateTransfer").val();
        var referenceNumberCorporate = $("#referenceNumberCorporate").val();
        var referenceDateCorporate = $("#referenceDateCorporate").val();

        if (due == "" || due == 0) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter due amount...!</span>");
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
</script>