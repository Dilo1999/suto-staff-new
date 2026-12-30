<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Used Product:</h3>
    <?php
    if (isset($_POST['submit'])) {

        $model_id = (int) $_POST['model_id'];
        $model_name = $_POST['model_name'];
        $agent_id = (int) $_POST['agent_id'];

        $sale_price = ($_POST['sale_price']);
        $max_discount = ($_POST['max_discount']);
        $min_advance = ($_POST['min_advance']);

        $built_year = ($_POST['built_year']);
        $color = ($_POST['color']);
        $registration_number = ($_POST['registration_number']);

        $engine_no = ($_POST['engine_no']);
        $frame_no = ($_POST['frame_no']);
        $remarks = ($_POST['remarks']);
        $sale_type = $_POST['sale_type'];

        $status = 'available';
        $conditions = 'used';

        try {

            $checkQuery = "SELECT * FROM products WHERE (engine_no=:engine_no OR frame_no=:frame_no) AND conditions=:conditions";
            $checkSql = $db->prepare($checkQuery);
            $checkSql->execute(array(':engine_no' => $engine_no, ':frame_no' => $frame_no, ':conditions' => $conditions));
            $checkCount = $checkSql->rowCount();
            if ($checkCount > 0) {
                echo "<div class='alert-box alert'>Cycle already exist {$engine_no}/{$frame_no}...!</div>";
            } else {

                $proQuery = "INSERT INTO products(sale_type, model_id, name, agent_id, sale_price, max_discount, min_advance, built_year, color, registration_number, engine_no, frame_no, remarks, status, conditions) 
                VALUES(:sale_type, :model_id, :name, :agent_id, :sale_price, :max_discount, :min_advance, :built_year, :color, :registration_number, :engine_no, :frame_no, :remarks, :status, :conditions)";

                $proSql = $db->prepare($proQuery);
                $proSql->execute(array(
                    ':sale_type' => $sale_type,
                    ':model_id' => $model_id,
                    ':name' => $model_name,
                    ':agent_id' => $agent_id,
                    ':sale_price' => $sale_price,
                    ':max_discount' => $max_discount,
                    ':min_advance' => $min_advance,
                    ':built_year' => $built_year,
                    ':color' => $color,
                    ':registration_number' => $registration_number,
                    ':engine_no' => $engine_no,
                    ':frame_no' => $frame_no,
                    ':remarks' => $remarks,
                    ':status' => $status,
                    ':conditions' => $conditions,
                ));

                echo "<div class='alert-box success'>{$engine_no} | {$frame_no} Has been Added</div>";
                echo "<script>window.location='" . $siteurl . "/staff/view-products';</script>";
            }
        } catch (PDOException $e) {
            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
        }
    }
    ?>

    <form action="" method="post" onsubmit="return validateForm();">
        <input type="hidden" name="model_name" id="model_name">
        <div class='large-12 columns' id="info-box"></div>

        <div class="large-12 panel columns">

            <div class="large-12 columns">
                <label for="">Model:</label>
                <select name="model_id" id="model_id">
                    <option value="0" selected>--- Select Model ---</option>
                    <?php
                    $modelQuery = "SELECT * FROM models ORDER BY model_name";
                    $modelSql = $db->prepare($modelQuery);
                    $modelSql->execute();
                    $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($modelRows as $modelRows) {
                        echo "<option value='{$modelRows['model_id']}'>{$modelRows['model_name']} | {$modelRows['built_year']} | {$modelRows['color']}</option>";
                    }
                    ?>
                </select>
                <br>
            </div>
            <hr>
            <div class="large-6 columns">
                <label for="">Built Year:</label>
                <input type="text" name="built_year" id="built_year" readonly>
            </div>
            <div class="large-6 columns">
                <label for="">Color:</label>
                <input type="text" name="color" id="color" readonly>
            </div>
            <hr>

            <div class="large-6 columns">
                <label for="">Type:</label>
                <select name="sale_type" id="sale_type">
                    <option value="0" selected>--- Select Type ---</option>
                    <option value="fullcash">FULL-CASH</option>
                    <option value="installment">INSTALLMENT</option>
                </select>
                <br>
            </div>

            <div class="large-6 columns">
                <label for="">Location:</label>
                <select name="agent_id" id="agent_id">
                    <option value="0" selected>--- Select Location ---</option>
                    <?php
                    $locationQuery = "SELECT * FROM locations ORDER by name";
                    $locationSql = $db->prepare($locationQuery);
                    $locationSql->execute();
                    $locationRows = $locationSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($locationRows as $locationRows) {
                        echo "<option value='" . $locationRows['id'] . "'>" . $locationRows['name'] . "</option>";
                    }
                    ?>
                </select>
                <br>
            </div>

            <div class="large-4 columns">
                <label for="">Sale Price:</label>
                <input type="text" name="sale_price" id="sale_price">
            </div>
            <div class="large-4 columns">
                <label for="">Max. Discount:</label>
                <input type="text" name="max_discount" id="max_discount">
            </div>
            <div class="large-4 columns">
                <label for="">Min. Advance:</label>
                <input type="text" name="min_advance" id="min_advance">
            </div>

            <div class="large-4 columns ">
                <label for="">Registration #: (AA0A-P0001)</label>
                <input type="text" name="registration_number" id="registration_number" oninput="this.value = this.value.toUpperCase()">
            </div>
            <div class="large-4 columns">
                <label for="">Engine Number:</label>
                <input type="text" name="engine_no" id="engine_no">
            </div>
            <div class="large-4 columns">
                <label for="">Chasis Number:</label>
                <input type="text" name="frame_no" id="frame_no">
            </div>

            <div class="large-12 columns">
                <label for="">Remarks:</label>
                <input type="text" name="remarks" id="remarks">
            </div>
        </div>

        <div class="large-12 panel columns">
            <div class="panel" id="info-box"></div>
            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
            <button type="submit" name="submit" class="button highlight radius">Submit</button>
        </div>
    </form>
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
    var table;
    $(document).ready(function() {

        $('#registration_number').mask('AA0A-A0000');

        $('#sale_price').mask("###0.00", {
            reverse: true
        });
        $('#max_discount').mask("###0.00", {
            reverse: true
        });
        $('#min_advance').mask("###0.00", {
            reverse: true
        });
    });

    function validateForm() {
        var sale_type = $("#sale_type").val();
        var model_id = $("#model_id").val();
        var agent_id = $("#agent_id").val();
        var sale_price = $("#sale_price").val();
        var max_discount = $("#max_discount").val();
        var min_advance = $("#min_advance").val();
        var built_year = $("#built_year").val();
        var color = $("#color").val();
        var registration_number = $("#registration_number").val();
        var engine_no = $("#engine_no").val();
        var frame_no = $("#frame_no").val();

        if (sale_type == '' || sale_type == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please select type...!</span>");
            $("#sale_type").focus();
            return false;
        } else if (model_id == '' || model_id == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please select model...!</span>");
            $("#model_id").focus();
            return false;
        } else if (agent_id == '' || agent_id == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please select localtion...!</span>");
            $("#agent_id").focus();
            return false;
        } else if (sale_price == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter price...!</span>");
            $("#sale_price").focus();
            return false;
        } else if (max_discount == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter max. discount...!</span>");
            $("#max_discount").focus();
            return false;
        } else if (min_advance == '') {
            $("#info-min_advance").empty().addClass("info-box").html("<span>Please enter min. advance...!</span>");
            $("#model_id").focus();
            return false;
        } else if (built_year == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter built year...!</span>");
            $("#built_year").focus();
            return false;
        } else if (color == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter color...!</span>");
            $("#color").focus();
            return false;
        } else if (registration_number == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter registration number...!</span>");
            $("#registration_number").focus();
            return false;
        } else if (engine_no == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter engine number...!</span>");
            $("#engine_no").focus();
            return false;
        } else if (frame_no == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter frame number...!</span>");
            $("#frame_no").focus();
            return false;
        } else {
            return true;
        }
    }

    $('#model_id').on('change', function() {
        var model_id = this.options[this.selectedIndex].value;
        var url = "<?php echo $siteurl; ?>apifuntions.php?type=getModelById&id=" + model_id + "";

        $.ajax({
            type: "GET",
            url: url,
            data: $(this).serialize(),
            success: function(response) {
                var result = JSON.parse(response);
                $.each(result, function(i, mod) {

                    $("#model_name").val(mod.model_name);
                    $("#sale_price").val(mod.sale_price);
                    $("#max_discount").val(mod.max_discount);
                    $("#min_advance").val(mod.min_advance);
                    $("#built_year").val(mod.built_year);
                    $("#color").val(mod.color);
                });
            }
        });
    });

    function validateFilter(event) {
        event.preventDefault();
    }
</script>