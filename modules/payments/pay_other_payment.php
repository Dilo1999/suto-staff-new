<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}
?>
<div class="row">
    <div class="large-12 columns">

        <h4><i class="fa fa-motorcycle"></i>Pay Other Payment</h4>
        <?php

        if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {

            $member_id = (int)($_POST['member_id']);
            $paymentAmount = (float)($_POST['paymentAmount']);
            $paymentDate = date("Y-m-d H:i:s");

            $master_type = 'other';
            $type = ($_POST['type']);
            $method = ($_POST['method']);

            $referenceDateCheque = ($_POST['referenceDateCheque']);
            $referenceNumberCheque = ($_POST['referenceNumberCheque']);

            $referenceDateTransfer = ($_POST['referenceDateTransfer']);
            $referenceNumberTransfer = ($_POST['referenceNumberTransfer']);

            $referenceDateCorporate = ($_POST['referenceDateCorporate']);
            $referenceNumberCorporate = ($_POST['referenceNumberCorporate']);

            $referenceDate = null;
            $referenceNumber = null;
            $referencePath = null;
            $isSlipUploaded = 'no';

            if ($method == 'card') {
                $referenceNumber = $referenceNumberCard;
            }
            if ($method == 'cheque') {
                $referenceDate = $referenceDateCheque;
                $referenceNumber = $referenceNumberCheque;
            }
            if ($method == 'banktransfer') {
                $referenceDate = $referenceDateTransfer;
                $referenceNumber = $referenceNumberTransfer;

                $info = pathinfo($_FILES['referencePathTransfer']['name']);
                $ext = $info['extension']; // get the extension of the file
                $newname = "{$referenceNumber}.{$ext}";
                if (move_uploaded_file($_FILES['referencePathTransfer']['tmp_name'], "{$destination}slip_upload/{$newname}")) {
                    $referencePath = "{$destination}slip_upload/{$newname}";
                    $isSlipUploaded = 'yes';
                }
            }
            if ($method == 'corporate') {
                $referenceDate = $referenceDateCorporate;
                $referenceNumber = $referenceNumberCorporate;

                $info = pathinfo($_FILES['referencePathCorporate']['name']);
                $ext = $info['extension']; // get the extension of the file
                $newname = "{$referenceNumber}.{$ext}";
                if (move_uploaded_file($_FILES['referencePathCorporate']['tmp_name'], "{$destination}slip_upload/{$newname}")) {
                    $referencePath = "{$destination}slip_upload/{$newname}";
                    $isSlipUploaded = 'yes';
                }
            }

            $checkRefQuery = "SELECT * FROM payment_master WHERE referenceNumber=:referenceNumber LIMIT 1";
            $checkRefSql = $db->prepare($checkRefQuery);
            $checkRefSql->execute(array(':referenceNumber' => $referenceNumber));
            $checkRefCount = $checkRefSql->rowCount();
            if ($checkRefCount > 0) {
                echo "<div class='large-12 columns info-box'><span>{$referenceNumber} reference number already exist in system...!</span></div>";
            } else {

                try {

                    //Payment Master Table
                    $insertMasterQuery = "INSERT into payment_master(user, referenceDate, referenceNumber, referencePath, isSlipUploaded, agent_id, taken_by, type, method, payment_date, amount, balance)
                    VALUES(:user, :referenceDate, :referenceNumber, :referencePath, :isSlipUploaded, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance)";

                    $insertMasterSql = $db->prepare($insertMasterQuery);
                    $insertMasterSql->execute(array(
                        ':user' => $member_id,
                        ':referenceDate' => $referenceDate,
                        ':referenceNumber' => $referenceNumber,
                        ':referencePath' => $referencePath,
                        ':isSlipUploaded' => $isSlipUploaded,
                        ':type' => $master_type,
                        ':method' => $method,
                        ':payment_date' => $paymentDate,
                        ':amount' => $paymentAmount,
                        ':balance' => 0,
                        ':taken_by' => $_SESSION['staff_id'],
                        ':agent_id' => $_SESSION['agent_id'],
                    ));
                    $payment_master_id = $db->lastInsertId();
                    //Payment Master Table

                    $insertPaymentQuery = "INSERT into payments(user, referenceDate, referenceNumber, agent_id, taken_by, method, payment_date, amount, type, balance, payment_master_id)
                    VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :method, :payment_date, :amount, :type, :balance, :payment_master_id)";

                    $insertPaymentSql = $db->prepare($insertPaymentQuery);
                    $insertPaymentSql->execute(array(
                        ':user' => $member_id,
                        ':referenceDate' => $referenceDate,
                        ':referenceNumber' => $referenceNumber,
                        ':method' => $method,
                        ':payment_date' => $paymentDate,
                        ':amount' => $paymentAmount,
                        ':type' => $type,
                        ':balance' => 0,
                        ':taken_by' => $_SESSION['staff_id'],
                        ':agent_id' => $_SESSION['agent_id'],
                        ':payment_master_id' => $payment_master_id,
                    ));

                    echo "<div class='large-12 columns success-box'><span>Other payment taken successfully</span></div>";
                    echo "<script>window.location='" . $siteurl . "/staff/view-payment';</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }
        }
        $_SESSION['key'] = mt_rand(1, 1000);
        ?>

        <form action="" method="post" onsubmit="return validateForm();">
            <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
            <input type="hidden" name="member_id" id="member_id" value="0">
            <div class='large-12 columns' id="info-box"></div>

            <div class="large-12 panel columns">

                <fieldset style="width: 100%;">
                    <legend>OTHER PAYMENTS</legend>
                    <hr>

                    <div class="large-12 columns">
                        <input type="text" name="member_id_no" id="member_id_no" placeholder="Search Member" />
                        <div id="suggesstion-box"></div>
                        <br>
                    </div>
                    <hr>

                    <div class="large-12 columns">
                        <span class="primary label radius">Type</span>
                        <select name="type" id="type">
                            <option value="0" selected>--- Select Type ---</option>
                            <option value="zonechange">Zone Change</option>
                            <option value="parkingviolation">Parking Violation</option>
                            <option value="latefine">Late Fine</option>
                            <option value="towcharge">Tow Charge</option>
                            <option value="courtcharge">Court Charge</option>
                            <option value="ownershipchange">Ownership Change</option>
                        </select>
                        <br>
                    </div>

                    <div class="large-12 columns">
                        <span class="primary label radius">Amount</span>
                        <input type="text" name="paymentAmount" id="paymentAmount">
                    </div>

                    <div class="large-12 columns">
                        <span class="primary label radius">Method</span>
                        <select name="method" id="method">
                            <option value="0" selected>--- Select Method ---</option>
                            <option value="cash">Cash</option>
                            <option value="cheque">Cheque</option>
                            <option value="card">Card</option>
                            <option value="banktransfer">Bank Transfer</option>
                            <option value="corporate">Corporate</option>

                        </select>
                        <hr>

                        <div id="chequeDiv" style="display:none;">
                            <span class="success label radius">Cheque #</span>
                            <input type="text" name="referenceNumberCheque" id="referenceNumberCheque">
                            <span class="success label radius">Cheque Date :</span>
                            <input type="text" name="referenceDateCheque" id="referenceDateCheque">
                            <hr>
                            <span style="color:red;  font-size:x-small">Note: Plesae enter the correct cheque date, number and bank, that shows in cheque leaf...!</span>
                        </div>
                        <div id="banktransferDiv" style="display:none;">
                            <span class="success label radius">BLAZ #</span>
                            <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer">

                            <span class="success label radius">Slip Date</span>
                            <input type="text" name="referenceDateTransfer" id="referenceDateTransfer">

                            <span class="success label radius">Slip</span>
                            <input type="file" accept="image/png, image/jpeg" class="form-control" name="referencePathTransfer" id="referencePathTransfer">
                            <hr>
                            <span style="color:red; font-size:x-small">Note: Plesae enter the correct slip date and BLAZ number, that shows in transfer slip...!</span>
                        </div>
                        <div id="corporateDiv" style="display:none;">
                            <span class="success label radius">Deal #</span>
                            <input type="text" name="referenceNumberCorporate" id="referenceNumberCorporate">

                            <span class="success label radius">Deal Date</span>
                            <input type="text" name="referenceDateCorporate" id="referenceDateCorporate">

                            <span class="success label radius">Slip</span>
                            <input type="file" accept="image/png, image/jpeg" class="form-control" name="referencePathCorporate" id="referencePathCorporate">
                            <hr>
                            <span style="color:red; font-size:x-small">Note: Plesae enter the correct payment advice date and DEAL, that shows in paymeny advice...!</span>
                        </div>
                    </div>

                    <div class="large-12 columns">
                        <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>,
                            certify that the above information is true and correct</div>
                        <button name="submit" id="sbtn" class="success button">Pay</button>
                    </div>

                </fieldset>

            </div>
        </form>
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

        $("#member_id_no").keyup(function() {
            $.ajax({
                type: "POST",
                url: "get_members_api.php",
                data: 'id_no=' + $(this).val(),
                beforeSend: function() {
                    $("#member_id_no").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
                },
                success: function(data) {
                    $("#suggesstion-box").show();
                    $("#suggesstion-box").html(data);
                    $("#member_id_no").css("background", "#FFF");
                }
            });
        });

        $('#paymentAmount').mask("###0.00", {
            reverse: true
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

    function selectMember(memberId, memberText) {
        console.log(memberId, memberText);

        $("#member_id").val(memberId);
        $("#member_id_no").text(memberText);
        $("#suggesstion-box").hide();
    }

    function validateForm() {

        var paymentAmount = Number($("#paymentAmount").val());
        var member_id = $("#member_id").val();
        var type = $("#type").val();
        var method = $("#method").val();

        var referenceNumberCard = $("#referenceNumberCard").val();

        var referenceNumberCheque = $("#referenceNumberCheque").val();
        var referenceDateCheque = $("#referenceDateCheque").val();

        var referenceNumberTransfer = $("#referenceNumberTransfer").val();
        var referenceDateTransfer = $("#referenceDateTransfer").val();
        var referencePathTransfer = $("#referencePathTransfer").val();

        var referenceNumberCorporate = $("#referenceNumberCorporate").val();
        var referenceDateCorporate = $("#referenceDateCorporate").val();
        var referencePathCorporate = $("#referencePathCorporate").val();

        if (member_id == "" || member_id == 0) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please select customer...!</span>");
            return false;
        } else if (amount == "" || amount == 0) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter amount...!</span>");
            return false;
        } else if (method == "" || method == 0) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please select payment method...!</span>");
            return false;
        } else if (type == "" || type == 0) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please select payment method...!</span>");
            return false;
        } else if (method == "card" && referenceNumberCard == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter reference #...!</span>");
            return false;
        } else if (method == "cheque" && referenceNumberCheque == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter cheque #...!</span>");
            return false;
        } else if (method == "cheque" && referenceDateCheque == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter cheque date...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceNumberTransfer == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter slip #...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceDateTransfer == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter slip date...!</span>");
            return false;
        } else if (method == "banktransfer" && referencePathTransfer == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please upload slip...!</span>");
            return false;
        } else if (method == "corporate" && referenceNumberCorporate == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter deal #...!</span>");
            return false;
        } else if (method == "corporate" && referenceDateCorporate == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter deal date...!</span>");
            return false;
        } else if (method == "corporate" && referencePathCorporate == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please upload slip...!</span>");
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