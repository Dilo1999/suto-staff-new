<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Model:</h3>
    <?php
    if (isset($_POST['submit'])) {

        $model_name = $_POST['model_name'];
        $built_year = $_POST['built_year'];
        $color = $_POST['color'];
        $sale_price = (float)($_POST['sale_price']);
        $min_advance = (float)($_POST['min_advance']);
        $max_discount = (float)($_POST['max_discount']);

        try {
            $checkModelQuery = "SELECT * FROM models WHERE model_name=:model_name AND built_year=:built_year AND color=:color";
            $checkModelSql = $db->prepare($checkModelQuery);
            $checkModelSql->execute(array(':model_name' => $model_name, ':built_year' => $built_year, ':color' => $color));
            $checkModelCount = $checkModelSql->rowCount();

            if ($checkModelCount > 0) {
                echo "<div class='alert-box alert'>Error...! ({$model_name}|{$built_year}|{$color}) model exists...!</div>";
            } else {
                $model_name = "{$model_name} | {$built_year} | {$color}";

                $modelQuery = "INSERT INTO models(model_name, built_year, color) VALUES (:model_name, :built_year, :color)";
                $modelSql = $db->prepare($modelQuery);
                $modelSql->execute(array(
                    ':model_name' => $model_name,
                    ':built_year' => $built_year,
                    ':color' => $color
                ));

                $last_model_id = $db->lastInsertId();

                $enterPriceQuery = "INSERT INTO model_prices(model_id, sale_price, max_discount, min_advance, status, createdBy) VALUES(:model_id, :sale_price, :max_discount, :min_advance, :status, :createdBy)";
                $enterPriceSql = $db->prepare($enterPriceQuery);
                $enterPriceSql->execute(array(
                    ':model_id' => $last_model_id,
                    ':sale_price' => $sale_price,
                    ':max_discount' => $max_discount,
                    ':min_advance' => $min_advance,
                    ':createdBy' => $_SESSION['staffname'],
                    ':status' => 1
                ));

                echo "<div class='alert-box success'>Model added</div>";
                echo "<script>window.history.go(-2);</script>";
            }
        } catch (PDOException $e) {
            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
        }
    }
    ?>
    <form method="post" onsubmit="return validateForm();">
        <div class='large-12 columns' id="info-box"></div>

        <div class="large-12 panel columns">

            <div class="large-4 columns">
                <label for="">Name:</label>
                <input type="text" name="model_name" id="model_name" />
            </div>
            <div class="large-4 columns">
                <label for="">Year:</label>
                <input type="text" name="built_year" id="built_year" />
            </div>
            <div class="large-4 columns">
                <label for="">Color:</label>
                <input type="text" name="color" id="color" />
            </div>

            <div class="large-4 columns">
                <label for="">Sale Price:</label>
                <input type="text" name="sale_price" id="sale_price" />
            </div>
            <div class="large-4 columns">
                <label for="">Min. Advance:</label>
                <input type="text" name="min_advance" id="min_advance" />
            </div>
            <div class="large-4 columns">
                <label for="">Max Discount:</label>
                <input type="text" name="max_discount" id="max_discount" />
            </div>

        </div>

        <div class="large-12 panel columns">
            <div class="alert-box info radius">Model created by: <?php echo $_SESSION['staffname']; ?></div>
            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
            <button type="submit" name="submit" class="button">Submit</button>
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
    $(document).ready(function() {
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

    $("#model_name").keyup(function() {
        $(this).val($(this).val().toUpperCase());
    });


    function validateForm() {
        var model_name = $("#model_name").val();
        var built_year = $("#built_year").val();
        var color = $("#color").val();
        var sale_price = $("#sale_price").val();
        var min_advance = $("#min_advance").val();
        var max_discount = $("#max_discount").val();

        if (model_name == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter model name...!</span>");
            return false;
        } else if (built_year == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter year...!</span>");
            return false;
        } else if (color == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter color...!</span>");
            return false;
        } else if (sale_price == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter sale price...!</span>");
            return false;
        } else if (min_advance == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter min. advance...!</span>");
            return false;
        } else if (max_discount == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter max. discount...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>