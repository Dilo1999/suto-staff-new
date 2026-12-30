<?php
if (!defined('direct')) {
    die('Sorry');
}
?>

<div class="row">
    <h3>Add Annual-Fee Direct:</h3>
    <?php

    if (isset($_GET['id'])) {

        $proQuery = "SELECT pro.*, modl.model_name, modl.built_year, modl.color
		FROM products as pro
        JOIN  models as modl on pro.model_id = modl.model_id
		WHERE pro.id=:product_id LIMIT 1";

        $proSql = $db->prepare($proQuery);
        $proSql->execute(array(':product_id' => $_GET['id']));
        $proCount = $proSql->rowCount();
        if ($proCount == 0) {
            echo "<div class='alert-box alert'>Product Not Found</div>";
        } else {
            $proRows = $proSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($proRows as $proRows) {

                if (isset($_POST['submit'])) {
                    $product_id = (int) $_POST['product_id'];
                    $from_date = ($_POST['from_date']);
                    $to_date = ($_POST['to_date']);
                    $fee_amount = ($_POST['fee_amount']);
                    $sticker_status = ($_POST['sticker_status']);
                    $sticker_type = ($_POST['sticker_type']);
                    $remarks = ($_POST['remarks']);

                    if (empty($product_id)) {
                        echo "<div class='alert-box alert'>Please select product</div>";
                    } else if (empty($from_date)) {
                        echo "<div class='alert-box alert'>Please enter from date</div>";
                    } else if (empty($to_date)) {
                        echo "<div class='alert-box alert'>Please enter to date</div>";
                    } else if (empty($fee_amount)) {
                        echo "<div class='alert-box alert->Please enter fee amount</div>";
                    } else {
                        try {

                            $checkAnnualFeeQuery = "SELECT * FROM annual_fee WHERE sticker_status = 'active' AND product_id=:product_id";
                            $checkAnnualFeeSql = $db->prepare($checkAnnualFeeQuery);
                            $checkAnnualFeeSql->execute(array(':product_id' => $product_id));
                            $checkAnnualFeeRowCount = $checkAnnualFeeSql->rowCount();

                            $checkViolationQuery = "SELECT * FROM violation WHERE status = 'pending' AND product_id=:product_id";
                            $checkViolationSql = $db->prepare($checkViolationQuery);
                            $checkViolationSql->execute(array(':product_id' => $product_id));
                            $checkViolationRowCount = $checkViolationSql->rowCount();

                            if ($checkAnnualFeeRowCount > 0) {
                                echo "<div class='alert-box alert'>Error...! " . $checkAnnualFeeRowCount . " active sticker exists. Cannot process annaul fee...!</div>";
                            } else if ($checkViolationRowCount > 0) {
                                echo "<div class='alert-box alert'>Error...! " . $checkViolationRowCount . " pending violations exists. Cannot process annaul fee...!</div>";
                            } else {
                                $annualfeeQuery = "INSERT INTO annual_fee(product_id, created_date, created_by, from_date, to_date, fee_amount, sticker_status, sticker_type, remarks) VALUES(:product_id, :created_date, :created_by, :from_date, :to_date, :fee_amount, :sticker_status, :sticker_type, :remarks)";
                                $annualfeeSql = $db->prepare($annualfeeQuery);
                                $annualfeeSql->execute(array(
                                    ':product_id' => $product_id,
                                    ':created_date' => date('Y-m-d H:i:s'),
                                    ':created_by' => $_SESSION['staffname'],
                                    ':from_date' => $from_date,
                                    ':to_date' => $to_date,
                                    ':fee_amount' => $fee_amount,
                                    ':sticker_status' => $sticker_status,
                                    ':remarks' => $remarks,
                                    ':sticker_type' => $sticker_type
                                ));

                                echo "<div class='alert-box success'>Annual fee added</div>";
                                echo "<script>window.history.go(-2);</script>";
                            }
                        } catch (PDOException $e) {
                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                        }
                    }
                }
    ?>

                <form name="myForm" action="" method="post" onsubmit="return validateForm();">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class='large-12 panel columns'>
                        <input type="hidden" name="product_id" id="product_id" value="<?php echo $proRows['id']; ?>">

                        <div class="rows">
                            <div class="large-12 columns">
                                <legend>PRODUCT DETAILS</legend>
                                <span>Model : <b><?php echo $proRows['model_name'] ?></b></span><br>
                                <span>Year : <b><?php echo $proRows['built_year'] ?></b></span><br>
                                <span>Color : <b><?php echo $proRows['color'] ?></b></span><br>
                                <span>Engine # : <b><?php echo $proRows['engine_no'] ?></b></span><br>
                                <span>Frame # : <b><?php echo $proRows['frame_no'] ?></b></span><br>
                            </div>
                        </div>
                        <br>
                        <hr>
                        <br>

                        <div class="rows">
                            <div class="large-6 columns">
                                <label for="">Valid From:</label>
                                <input type="text" name="from_date" id="from_date">
                            </div>
                            <div class="large-6 columns">
                                <label for="">Valid To:</label>
                                <input type="text" name="to_date" id="to_date">
                            </div>
                        </div>

                        <div class="rows">
                            <div class="large-4 columns">
                                <label for="">Fee Amount:</label>
                                <input type="text" name="fee_amount" id="fee_amount" />
                            </div>

                            <div class="large-4 columns">
                                <label for="">Type:</label>
                                <select name="sticker_type" id="sticker_type">
                                    <option value="new" selected>New</option>
                                    <option value="renewal">Renewal</option>
                                </select>
                            </div>

                            <div class="large-4 columns">
                                <label for="">Status:</label>
                                <select name="sticker_status" id="sticker_status">
                                    <option value="active" selected>Active</option>
                                    <option value="expired">Expired</option>
                                    <option value="deactivated">Deactivated</option>
                                </select>
                            </div>
                        </div>

                        <div class="rows">
                            <div class="large-12 columns">
                                <label for="">Remarks:</label>
                                <textarea name="remarks" id="remarks" rows="4" cols="50"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="rows">
                        <div class="large-12 panel columns">
                            <button type="submit" name="submit" class="button">Submit</button>
                        </div>
                    </div>
                </form>
    <?php
            }
        }
    }
    ?>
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

        $('#fee_amount').mask("###0.00", {
            reverse: true
        });

        $('*[name=from_date]').appendDtpicker({
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=to_date]').appendDtpicker({
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });

        var date = new Date();
        var from_date = new Date(date.getFullYear(), date.getMonth(), 1);
        $('#from_date').val(formatDate(from_date));

        var to_date = new Date(from_date.getFullYear() + 1, from_date.getMonth(), from_date.getDate() - 1);
        $('#to_date').val(formatDate(to_date));

        $('#from_date').change(function() {
            var from_date = new Date(this.value);

            var to_date = new Date(from_date.getFullYear() + 1, from_date.getMonth(), from_date.getDate() - 1);
            $('#to_date').val(formatDate(to_date));
        });
    });

    function formatDate(date) {
        var d = new Date(date),
            month = '' + (d.getMonth() + 1),
            day = '' + d.getDate(),
            year = d.getFullYear();

        if (month.length < 2)
            month = '0' + month;
        if (day.length < 2)
            day = '0' + day;

        return [year, month, day].join('-');
    }

    function validateForm() {
        var product_id = $("#product_id").val();
        var fee_amount = $("#fee_amount").val();
        var from_date = $("#from_date").val();
        var to_date = $("#to_date").val();
        var sticker_status = $("#sticker_status").val();
        var sticker_type = $("#sticker_type").val();

        if (product_id == "" || product_id == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please select product...!</span>");
            return false;
        } else if (fee_amount == "" || fee_amount == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter amount...!</span>");
            return false;
        } else if (from_date == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select from date...!</span>");
            return false;
        } else if (to_date == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select to date...!</span>");
            return false;
        } else if (sticker_status == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select status...!</span>");
            return false;
        } else if (sticker_type == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select type...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>