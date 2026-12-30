<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Edit Promotion:</h3>
    <?php
    if (isset($_GET['id'])) {
        $promoQuery = "SELECT * FROM promotions WHERE promotion_id=:id LIMIT 1";
        $promoSql = $db->prepare($promoQuery);
        $promoSql->execute(array(':id' => $_GET['id']));
        $promoCount = $promoSql->rowCount();

        if ($promoCount == 0) {
            echo "<div class='alert-box alert'>Promotion Not Found</div>";
        } else {
            if (isset($_POST['submit'])) {

                $name = $_POST['name'];
                $promo_code = ($_POST['promo_code']);
                $type = ($_POST['type']);
                $start_date = ($_POST['start_date']);
                $end_date = ($_POST['end_date']);
                $status = ($_POST['status']);

                $advance = 0;
                $discount = 0;

                try {
                    $sql = $db->prepare("UPDATE promotions SET name=:name, type=:type, start_date=:start_date, end_date=:end_date, status=:status, promo_code=:promo_code, discount=:discount, advance=:advance WHERE promotion_id=:promotion_id LIMIT 1");

                    if ($type == 'discount') {
                        $advance = 0;
                        $discount = ($_POST['discount']);
                    } else if ($type == 'advance') {
                        $discount = 0;
                        $advance = ($_POST['advance']);
                    } else {
                        $discount = ($_POST['discount']);
                        $advance = ($_POST['advance']);
                    }

                    $sql->execute(array(
                        ':name' => $name,
                        ':type' => $type,
                        ':start_date' => $start_date,
                        ':end_date' => $end_date,
                        ':status' => $status,
                        ':promo_code' => $promo_code,
                        ':discount' => $discount,
                        ':advance' => $advance,
                        ':promotion_id' => $_GET['id']
                    ));

                    echo "<div class='alert-box success'>Promotion Edited</div>";
                    echo "<script>window.history.go(-2);</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }

            $promoRows = $promoSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($promoRows as $promoRows) {
    ?>

                <form name="myForm" action="" method="post" onsubmit="return validateForm();">

                    <div class="large-12 panel columns">
                        <div class="large-6 columns">
                            <label for="">Name:</label>
                            <input type="text" name="name" id="name" value="<?php echo $promoRows['name']; ?>" />
                        </div>

                        <div class="large-6 columns">
                            <label for="">Promo Code :</label>
                            <input type="text" name="promo_code" id="promo_code" value="<?php echo $promoRows['promo_code']; ?>" />
                        </div>

                        <div class="large-12 columns">
                            <label for="">Type :</label>
                            <select name="type" id="type">
                                <option value="discount" <?php if ($promoRows['type'] == "discount") {
                                                                echo "selected";
                                                            } ?>>Discount</option>
                                <option value="advance" <?php if ($promoRows['type'] == "advance") {
                                                            echo "selected";
                                                        } ?>>Advance</option>
                                <option value="both" <?php if ($promoRows['type'] == "both") {
                                                            echo "selected";
                                                        } ?>>Both</option>
                            </select>
                            <br>
                        </div>

                        <div class="large-12 columns" id="discountDiv" style="display:none;">
                            <label for="">Discount :</label>
                            <input type="text" name="discount" id="discount" value="<?php echo $promoRows['discount']; ?>" />
                        </div>

                        <div class="large-12 columns" id="advanceDiv" style="display:none;">
                            <label for="">Advance :</label>
                            <input type="text" name="advance" id="advance" value="<?php echo $promoRows['advance']; ?>" />
                        </div>

                        <div class="large-6 columns">
                            <label for="">Start Date:</label>
                            <input type="text" name="start_date" id="start_date" value="<?php echo $promoRows['start_date']; ?>">
                        </div>

                        <div class="large-6 columns">
                            <label for="">End Date:</label>
                            <input type="text" name="end_date" id="end_date" value="<?php echo $promoRows['end_date']; ?>">
                        </div>

                        <div class="large-12 columns">
                            <label for="">Status :</label>
                            <select name="status" id="status">
                                <option value="active" <?php if ($promoRows['status'] == "active") {
                                                            echo "selected";
                                                        } ?>>Active</option>
                                <option value="deactive" <?php if ($promoRows['status'] == "deactive") {
                                                                echo "selected";
                                                            } ?>>Deactive</option>
                                <option value="expired" <?php if ($promoRows['status'] == "expired") {
                                                            echo "selected";
                                                        } ?>>Expired</option>
                            </select>
                            <br>
                        </div>
                        <hr>

                        <div class="large-12 columns">
                            <div class="alert-box info radius">Promotion created by: <?php echo $_SESSION['staffname']; ?></div>
                            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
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

<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
    $(document).ready(function() {


        $('#discount').mask("###0.00", {
            reverse: true
        });
        $('#advance').mask("###0.00", {
            reverse: true
        });

        $('#type').change();


        $('*[name=start_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });

        $('*[name=end_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });



    });

    $('#promo_code').keyup(function(e) {
        if (this.value.length < 6) {
            this.value = 'PROMO_';
        } else if (this.value.indexOf('PROMO_') !== 0) {
            this.value = 'PROMO_' + String.fromCharCode(e.which).toLowerCase();
        }
    });


    $("#type").on('change', function() {
        $("#discountDiv").hide();
        $("#advanceDiv").hide();

        var type = $(this).val();
        if (type == 'both') {
            $("#discountDiv").show();
            $("#advanceDiv").show();
        } else if (type == 'discount') {
            $("#discountDiv").show();
        } else if (type == 'advance') {
            $("#advanceDiv").show();
        } else {
            $("#discountDiv").hide();
            $("#advanceDiv").hide();
        }
    });

    function validateForm() {
        var name = $("#name").val();
        var promo_code = $("#promo_code").val();
        var type = $("#type").val();
        var discount = $("#discount").val();
        var advance = $("#advance").val();
        var start_date = $("#start_date").val();
        var end_date = $("#end_date").val();
        var status = $("#status").val();

        if (name == '') {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter name...!</span>");
            return false;
        } else if (promo_code == '') {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter promo code...!</span>");
            return false;
        } else if (start_date == '') {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter start_date...!</span>");
            return false;
        } else if (end_date == '') {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter end_date...!</span>");
            return false;
        } else if (type == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please select type...!</span>");
            return false;
        } else if (type == "both" && discount == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter discount...!</span>");
            return false;
        } else if (method == "both" && advance == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter advance...!</span>");
            return false;
        } else if (type == "discount" && discount == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter discount...!</span>");
            return false;
        } else if (method == "advance" && advance == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter advance...!</span>");
            return false;
        } else if (status == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please select status...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>