<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}
?>
<div class="row">
    <div class="large-12 columns">
        <h4><i class="fa fa-motorcycle"></i>Product Change Payment</h4>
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
                        $product_id = $memberRows['product'];

                        $subTotal = (float)$memberRows['sale_price'] - (float)$memberRows['max_discount'] - (float)$memberRows['min_advance'] - (float)$memberRows['booking_fee'];

                        $installmentCharge = 0;
                        if ($memberRows['financial_charge'] == 'yes') {
                            $installmentCharge = $subTotal * 0.025;
                        }

                        $totalInstallmentCharge = $installmentCharge * $memberRows['installment_duration'];
                        $monthlyInstallment = $memberRows['installment_duration'] * $installmentCharge;
                        $finalPrice = $totalInstallmentCharge + $subTotal;
                        $balancePayment = 0;
                        $paidTotal = 0;

                        $payQuery = "SELECT * FROM payments WHERE user=:member_id";
                        $paySql = $db->prepare($payQuery);
                        $paySql->execute(array(':member_id' => $_GET['id']));
                        $payCount = $paySql->rowCount();
                        $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($payRows as $payRows) {
                            $paidTotal += (float) $payRows['amount'];
                        }
                        $balanceTotal =  $finalPrice - $paidTotal;

                        echo "<div class='large-4 columns label success'><h5>TOTAL : " . number_format($finalPrice, 2) . "</h5></div>";
                        echo "<div class='large-4 columns label success'><h5>PAID TOTAL: " . number_format($paidTotal, 2) . "</h5></div>";
                        echo "<div class='large-4 columns label success'><h5>BALANCE TOTAL: " . number_format($balancePayment, 2) . "</h5></div>";

                        if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {

                            $paidAmount = (float) ($_POST['paidAmount']);
                            $payment_date = ($_POST['date']);
                            $method = ($_POST['method']);
                            $referenceDateCheque = ($_POST['referenceDateCheque']);
                            $referenceNumberCheque = ($_POST['referenceNumberCheque']);
                            $referenceDateTransfer = ($_POST['referenceDateTransfer']);
                            $referenceNumberTransfer = ($_POST['referenceNumberTransfer']);
                            $referenceDateCorporate = ($_POST['referenceDateCorporate']);
                            $referenceNumberCorporate = ($_POST['referenceNumberCorporate']);

                            if ((float)$paidAmount > (float)$balanceTotal) {
                                echo "<div class='alert-box alert'>The Amount " . $paidAmount . " bigger than the balance total(" . $balanceTotal . ")...!</div>";
                            } else {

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

                                try {
                                    //Payment Master Table
                                    $sql = "INSERT into payment_master(product, user, referenceDate, referenceNumber, agent_id, taken_by, type, method, payment_date, amount) 
                                    VALUES(:product, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :type, :method, :payment_date, :amount)";

                                    $q = $db->prepare($sql);
                                    $q->execute(array(
                                        ':product' => $product_id,
                                        ':user' => $_GET['id'],
                                        ':referenceDate' => $referenceDate,
                                        ':referenceNumber' => $referenceNumber,
                                        ':type' =>  $master_type,
                                        ':method' =>  $method,
                                        ':payment_date' => date('Y-m-d H:i:s'),
                                        ':amount' => $paidAmount,
                                        ':taken_by' => $_SESSION['staff_id'],
                                        ':agent_id' => $_SESSION['agent_id']
                                    ));
                                    $payment_master_id = $db->lastInsertId();

                                    //Payment Master Table                               
                                    if ($payCount == 0) {

                                        $sql = "INSERT into payments(product, user, referenceDate, referenceNumber, agent_id, taken_by, method, payment_date, amount, type, balance, payment_master_id) 
                                    VALUES(:product, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :method, :payment_date, :amount, :type, :balance, :payment_master_id)";
                                        $q = $db->prepare($sql);
                                        $q->execute(array(
                                            ':product' => $product_id,
                                            ':user' => $_GET['id'],
                                            ':referenceDate' => $referenceDate,
                                            ':referenceNumber' => $referenceNumber,
                                            ':method' =>  $method,
                                            ':payment_date' => $payment_date,
                                            ':amount' => $paidAmount,
                                            ':type' => 'first',
                                            ':balance' => 0,
                                            ':taken_by' => $_SESSION['staff_id'],
                                            ':agent_id' => $_SESSION['agent_id'],
                                            ':payment_master_id' => $payment_master_id
                                        ));
                                        $balanceTotal -=  $paidAmount;
                                    } else {

                                        $sql = "INSERT into payments(product, user, referenceDate, referenceNumber, agent_id, taken_by, method, payment_date, amount, type, balance, payment_master_id) 
                                        VALUES(:product, :user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :method, :payment_date, :amount, :type, :balance, :payment_master_id)";
                                        $q = $db->prepare($sql);
                                        $q->execute(array(
                                            ':product' => $product_id,
                                            ':user' => $_GET['id'],
                                            ':referenceDate' => $referenceDate,
                                            ':referenceNumber' => $referenceNumber,
                                            ':method' =>  $method,
                                            ':payment_date' => $payment_date,
                                            ':amount' => $paidAmount,
                                            ':type' => 'installment',
                                            ':balance' => 0,
                                            ':taken_by' => $_SESSION['staff_id'],
                                            ':agent_id' => $_SESSION['agent_id'],
                                            ':payment_master_id' => $payment_master_id
                                        ));
                                        $balanceTotal -=  $paidAmount;
                                    }

                                    if ($balanceTotal == 0) {
                                        $memberSql = $db->prepare("UPDATE members SET status=:status WHERE id=:user LIMIT 1");
                                        $memberSql->execute(array(
                                            'status' => 'booked',
                                            ':user' => $_GET['id']
                                        ));
                                    }
                                } catch (PDOException $e) {
                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                }

                                echo "<div class='alert-box success'>Balance Paid Successfully</div>";
                                echo "<script>window.history.go(-2);</script>";
                            }
                        }
                        $_SESSION['key'] = mt_rand(1, 1000);
        ?>

                        <form action="" method="post" onsubmit="return validateForm();">
                            <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">

                            <div class="large-12 panel columns">
                                <fieldset style="color: blue">
                                    <legend>Payment Details:</legend>
                                    <div class="large-12 columns">
                                        <label for="">Amount:</label>
                                        <input type="text" name="paidAmount" id="paidAmount" class="success" value="<?php echo $balanceTotal; ?>">
                                    </div>
                                    <div class="large-12 columns">
                                        <label for="">Payment Date:</label>
                                        <input type="text" name="date" id="date" value="<?php echo date("Y-m-d H:i:s"); ?>">
                                    </div>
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
                                    <div class="large-12 columns">
                                        <div class="panel" id="info-box"></div>
                                        <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                                        <button name="submit" id="sbtn" class="success button">Process</button>
                                    </div>
                                </fieldset>
                            </div>
            <?php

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
    $(document).ready(function() {
        $('*[name=date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=referenceDateCheque]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=referenceDateTransfer]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=referenceDateCorporate]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });

        $('#paymentAmount').mask("###0.00", {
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