<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="large-12 columns">

    <div class="large-12 panel columns">
        <form action="" method="post">
            <div class="large-2 columns">
                <label for="">From Date:</label>
                <input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('y-m-d'); ?>">
                <label for="">To Date:</label>
                <input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('y-m-d'); ?>">
            </div>

            <div class="large-2 columns">
                <button name="submit" class="button small warning" type="submit">Cross Check</button>
                <button class="button highlight radius" onclick="history.go(-2)">Back</button>
            </div>

        </form>
    </div>

    <?php
    if (isset($_POST['submit'])) {

        $checkMemQuery = "SELECT * FROM members WHERE sale_type='installment'AND DATE(booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) ORDER BY booked_date";
        $checkMemSql = $db->prepare($checkMemQuery);
        $checkMemSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
        $checkMemCount = $checkMemSql->rowCount();
        echo "checkMemCount : {$checkMemCount}<br><br><br>";

        if ($checkMemCount > 0) {

            $checkMemRows = $checkMemSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($checkMemRows as $checkMemRows) {
                $sale_price = 0;
                $max_discount = 0;
                $special_discount = 0;
                $min_advance = 0;
                $financialChargeTotal = 0;
                $principle = 0;
                $finalDeal = 0;
                $monthly = 0;
                $balance = 0;
                $initialBalance = 0;

                echo "<hr>";
                echo "START CUSTOMER {$checkMemRows['id_no']}";
                echo "<hr>";

                $sale_price = $checkMemRows['sale_price'];
                $max_discount = $checkMemRows['max_discount'];
                $special_discount = $checkMemRows['special_discount'];
                $sale_type = $checkMemRows['sale_type'];

                if ($sale_type == 'installment') {
                    $min_advance = $checkMemRows['min_advance'];
                    $duration = $checkMemRows['installment_duration'];
                    $financial_charge = $checkMemRows['financial_charge'];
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
                }

                $checkPayQuery = "SELECT id, installment_id, payment_date, taken_by, user, type, method, payment_of, referenceDate, referenceNumber, agent_id, payment_master_id, remarks, sum(amount) as amount
                FROM payments 
                WHERE user=:member_id AND type IN ('first', 'bookingfee', 'additionaladvance', 'installment', 'final', 'cash', 'exchange')
                GROUP BY payment_date
                ORDER BY payment_date";

                $checkPaySql = $db->prepare($checkPayQuery);
                $checkPaySql->execute(array(':member_id' => $checkMemRows['id']));
                $checkPayCount = $checkPaySql->rowCount();
                echo "checkPayCount : {$checkPayCount}<br><br><br>";

                if ($checkPayCount > 0) {

                    $checkPayRows = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($checkPayRows as $checkPayRows) {

                        echo "sale_price : {$sale_price}<br>";
                        echo "min_advance : {$min_advance}<br>";
                        echo "special_discount : {$special_discount}<br>";
                        echo "principle : {$principle}<br>";
                        echo "finalDeal : {$finalDeal}<br>";
                        echo "<hr>";

                        echo "payment_date : {$checkPayRows['payment_date']} | taken_by : {$checkPayRows['taken_by']} | installment_id : {$checkPayRows['installment_id']} | amount : {$checkPayRows['amount']} | balance : {$balance}<br/>";

                        if ($checkPayRows['type'] == 'installment') {

                            echo "{principle : $principle} | {finalDeal : $finalDeal} | {balance : $balance} | {monthly : $monthly}<br/>";

                            $payCheck = "SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1;";
                            $paySql = $db->prepare($payCheck);
                            $paySql->execute(array(':member_id' => $checkMemRows['id'], ':payment_date' => $checkPayRows['payment_date']));
                            $payCount = $paySql->rowCount();
                            echo "payCount : {$payCount}<br/>";

                            if ($payCount == 0) {
                                echo 'No payment master records found<hr>';
                                $balance -= $checkPayRows['amount'];

                                $addPay = "INSERT into payment_master(installment_id, user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
                                VALUES(:installment_id, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";

                                $addPaySql = $db->prepare($addPay);
                                $addPaySql->execute(array(
                                    ':user' => $checkMemRows['id'],
                                    ':installment_id' => $checkPayRows['installment_id'],
                                    ':referenceDate' => $checkPayRows['referenceDate'],
                                    ':referenceNumber' => $checkPayRows['referenceNumber'],
                                    ':type' => 'normal',
                                    ':method' => $checkPayRows['method'],
                                    ':payment_date' => $checkPayRows['payment_date'],
                                    ':amount' => $checkPayRows['amount'],
                                    ':balance' => $balance,
                                    ':taken_by' => $checkPayRows['taken_by'],
                                    ':agent_id' => $checkPayRows['agent_id'],
                                ));
                                $payment_master_id = $db->lastInsertId();


                                $updatePay = $db->prepare("UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1");
                                $updatePay->execute(array(
                                    ':payment_master_id' => $payment_master_id,
                                    ':payment_id' => $checkPayRows['id'],
                                ));

                                echo 'Payment master records added<br>';
                            } else {

                                $balance -= $checkPayRows['amount'];

                                $updatePay = "UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND installment_id=:installment_id AND payment_date=:payment_date";
                                $updateSql = $db->prepare($updatePay);
                                $updateSql->execute(array(
                                    ':user' => $checkMemRows['id'],
                                    ':installment_id' => $checkPayRows['installment_id'],
                                    ':payment_date' => $checkPayRows['payment_date'],
                                    ':amount' => $checkPayRows['amount'],
                                    ':balance' => $balance
                                ));

                                echo 'Records found & Updated Balance<hr>';
                            }

                            $checkInstQuery = "SELECT * FROM installments WHERE balance > 0 AND user=:member_id AND id=:installment_id";
                            $checkInstSql = $db->prepare($checkInstQuery);
                            $checkInstSql->execute(array(':member_id' => $checkMemRows['id'], ':installment_id' => $checkPayRows['installment_id']));
                            $checkInstCount = $checkInstSql->rowCount();

                            if ($checkInstCount > 0) {

                                $updateInstaQuery = "UPDATE installments SET balance=:balance WHERE user=:member_id AND id=:installment_id";
                                $updateInstaSql = $db->prepare($updateInstaQuery);
                                $updateInstaSql->execute(array(
                                    ':member_id' => $checkMemRows['id'],
                                    ':installment_id' => $checkPayRows['installment_id'],
                                    ':balance' => $balance
                                ));
                                echo 'Installment Schema Updated<hr>';
                            }
                        } else {


                            echo "FIRST PAYMNENTS<br>";
                            $payCheck = "SELECT * FROM payment_master WHERE user=:member_id AND DATE(payment_date)=DATE(:payment_date) LIMIT 1;";
                            $paySql = $db->prepare($payCheck);
                            $paySql->execute(array(':member_id' => $checkMemRows['id'], ':payment_date' => $checkPayRows['payment_date']));
                            $payCount = $paySql->rowCount();
                            echo "payCount : {$payCount}<br/>";

                            if ($payCount == 0) {

                                echo 'No payment master records found<hr>';

                                $addPay = "INSERT into payment_master(user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount, balance)
                                VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";

                                $addPaySql = $db->prepare($addPay);
                                $addPaySql->execute(array(
                                    ':user' => $checkMemRows['id'],
                                    ':referenceDate' => $checkPayRows['referenceDate'],
                                    ':referenceNumber' => $checkPayRows['referenceNumber'],
                                    ':type' => 'normal',
                                    ':method' => $checkPayRows['method'],
                                    ':payment_date' => $checkPayRows['payment_date'],
                                    ':amount' => $checkPayRows['amount'],
                                    ':balance' => $initialBalance,
                                    ':taken_by' => $checkPayRows['taken_by'],
                                    ':agent_id' => $checkPayRows['agent_id'],
                                ));
                                $payment_master_id = $db->lastInsertId();

                                $updatePay = $db->prepare("UPDATE payments SET payment_master_id=:payment_master_id WHERE id=:payment_id LIMIT 1");
                                $updatePay->execute(array(
                                    ':payment_master_id' => $payment_master_id,
                                    ':payment_id' => $checkPayRows['id'],
                                ));
                                echo 'Payment master records added<br>';


                                $checkInstQuery = "SELECT * FROM installments WHERE balance > 0 AND user=:member_id";
                                $checkInstSql = $db->prepare($checkInstQuery);
                                $checkInstSql->execute(array(':member_id' => $checkMemRows['id']));
                                $checkInstCount = $checkInstSql->rowCount();

                                if ($checkInstCount > 0) {

                                    if ($special_discount > 0) {
                                        $updateInstaQuery = "UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id";
                                        $updateInstaSql = $db->prepare($updateInstaQuery);
                                        $updateInstaSql->execute(array(
                                            ':member_id' => $checkMemRows['id'],
                                            ':first_payment' => $special_discount,
                                            ':balance' => $initialBalance,
                                            ':monthly_payment' => $monthly
                                        ));

                                        echo 'Installment Schema Updated With Exchange Value<hr>';
                                    } else {
                                        $updateInstaQuery = "UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id";
                                        $updateInstaSql = $db->prepare($updateInstaQuery);
                                        $updateInstaSql->execute(array(
                                            ':member_id' => $checkMemRows['id'],
                                            ':first_payment' => $min_advance,
                                            ':balance' => $initialBalance,
                                            ':monthly_payment' => $monthly
                                        ));

                                        echo 'Installment Schema Updated With Advance<hr>';
                                    }
                                }
                            } else {

                                $updatePay = "UPDATE payment_master SET amount=:amount, balance=:balance WHERE user=:user AND payment_date=:payment_date";
                                $updateSql = $db->prepare($updatePay);
                                $updateSql->execute(array(
                                    ':user' => $checkMemRows['id'],
                                    ':payment_date' => $checkPayRows['payment_date'],
                                    ':amount' => $checkPayRows['amount'],
                                    ':balance' => $initialBalance
                                ));
                                echo 'Records found & Updated Balance<hr>';


                                $checkInstQuery = "SELECT * FROM installments WHERE balance > 0 AND user=:member_id";
                                $checkInstSql = $db->prepare($checkInstQuery);
                                $checkInstSql->execute(array(':member_id' => $checkMemRows['id']));
                                $checkInstCount = $checkInstSql->rowCount();

                                if ($checkInstCount > 0) {

                                    if ($special_discount > 0) {
                                        $updateInstaQuery = "UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id";
                                        $updateInstaSql = $db->prepare($updateInstaQuery);
                                        $updateInstaSql->execute(array(
                                            ':member_id' => $checkMemRows['id'],
                                            ':first_payment' => $special_discount,
                                            ':balance' => $initialBalance,
                                            ':monthly_payment' => $monthly
                                        ));

                                        echo 'Installment Schema Updated With Exchange Value<hr>';
                                    } else {
                                        $updateInstaQuery = "UPDATE installments SET first_payment=:first_payment, balance=:balance, monthly_payment=:monthly_payment WHERE user=:member_id";
                                        $updateInstaSql = $db->prepare($updateInstaQuery);
                                        $updateInstaSql->execute(array(
                                            ':member_id' => $checkMemRows['id'],
                                            ':first_payment' => $min_advance,
                                            ':balance' => $initialBalance,
                                            ':monthly_payment' => $monthly
                                        ));

                                        echo 'Installment Schema Updated With Advance<hr>';
                                    }
                                }
                            }
                        }
                    }
                } else {
                    echo "No payment records";
                }

                echo "<hr>";
                echo "END CUSTOMER {$checkMemRows['id_no']}";
                echo "<hr>";
                echo "<br><br>";
            }
        }
    }
    ?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    $(document).ready(function() {


        $('*[name=from_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });

        $('*[name=to_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
    });
</script>