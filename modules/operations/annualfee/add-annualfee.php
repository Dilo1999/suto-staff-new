<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Annual-Fee:</h3>
    <?php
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

            <div class="rows">
                <div class="large-12 columns">
                    <label for="">Select a product</label>
                    <select name="product_id" id="product_id">
                        <option value="0" selected>--- Choose Product ---</option>
                        <?php
                        $productQuery = "SELECT pro.*, mem.fullname, mem.id_no, mem.id as member_id
				        FROM products as pro
				        JOIN member_products as mempro on pro.id = mempro.product_id
				        JOIN members as mem on mempro.member_id = mem.id
				        WHERE !ISNULL(pro.registration_number)
				        ORDER by mem.id ASC";

                        $productSql = $db->prepare($productQuery);
                        $productSql->execute();
                        $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($productRows as $productRows) {
                        ?>
                            <option value="<?php echo $productRows['id']; ?>">
                                CUS-<?php echo sprintf("%06d", $productRows['member_id']); ?> | <?php echo "{$productRows['fullname']} ({$productRows['id_no']}) | {$productRows['engine_no']} | {$productRows['registration_number']}"; ?></option>
                        <?php
                        }
                        ?>
                    </select>
                </div>
            </div>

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
                        <option value="expired" disabled>Expired</option>
                        <option value="deactivated" disabled>Deactivated</option>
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
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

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