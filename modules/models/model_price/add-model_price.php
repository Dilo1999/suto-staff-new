<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Model Price:</h3>
    <?php

    if (isset($_GET['id'])) {
        $modelQuery = "SELECT modl.model_id, modl.model_name, modl.built_year, modl.color, modlp.sale_price, modlp.min_advance, modlp.max_discount
        FROM models modl
        LEFT JOIN model_prices modlp on modl.model_id=modlp.model_id AND modlp.status=1
        WHERE modl.model_id=:model_id 
        LIMIT 1";

        $modelSql = $db->prepare($modelQuery);
        $modelSql->execute(array(':model_id' => $_GET['id']));
        $modelCount = $modelSql->rowCount();

        if ($modelCount == 0) {
            echo "<div class='large-12 columns info-box'><span>Model Not Found</div>";
        } else {
            $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($modelRows as $modelRows) {
                if (isset($_POST['submit'])) {
                    $model_id = $_POST['model_id'];
                    $sale_price = $_POST['sale_price'];
                    $max_discount = $_POST['max_discount'];
                    $min_advance = $_POST['min_advance'];

                    if ($sale_price == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter price...!</span></div>";
                    } else if ($max_discount == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter max discount...!</span></div>";
                    } else if ($min_advance == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter min advance...!</span></div>";
                    } else {

                        try {

                            $updatePriceQuery = "UPDATE model_prices SET status=0 WHERE model_id=:model_id AND status=1 LIMIT 1";
                            $updatePriceSql = $db->prepare($updatePriceQuery);
                            $updatePriceSql->execute(array(':model_id' => $_GET['id']));

                            $enterPriceQuery = "INSERT INTO model_prices(model_id, sale_price, max_discount, min_advance, status, createdBy) VALUES(:model_id, :sale_price, :max_discount, :min_advance, :status, :createdBy)";
                            $enterPriceSql = $db->prepare($enterPriceQuery);
                            $enterPriceSql->execute(array(
                                ':model_id' => $model_id,
                                ':sale_price' => $sale_price,
                                ':max_discount' => $max_discount,
                                ':min_advance' => $min_advance,
                                ':createdBy' => $_SESSION['staffname'],
                                ':status' => 1
                            ));

                            $updateProduct = $db->prepare("UPDATE products SET sale_price=:sale_price, max_discount=:max_discount, min_advance=:min_advance WHERE model_id=:model_id AND status='available'");
                            $updateProduct->execute(array(
                                ':sale_price' => $sale_price,
                                ':max_discount' => $max_discount,
                                ':min_advance' => $min_advance,
                                ':model_id' => $model_id,
                            ));

                            echo "<div class='large-12 columns success-box'><span>{$modelRows['model_name']} - {$sale_price} price added successfully</span></div>";
                            echo "<script>window.history.go(-2);</script>";
                        } catch (PDOException $e) {
                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                        }
                    }
                }
    ?>
                <fieldset class="large-12 panel columns">
                    <tr>
                        <td>Model Name : <?php echo $modelRows['model_name']; ?></td><br>
                        <td>Sale Price : <?php echo number_format($modelRows['sale_price'], 2); ?></td><br>
                        <td>Max Discount : <?php echo number_format($modelRows['max_discount'], 2); ?></td><br>
                        <td>Min Advance : <?php echo number_format($modelRows['min_advance'], 2); ?></td><br>
                    </tr>
                </fieldset>
                <hr>
                <form action="" method="post" onsubmit="return validateForm();">
                    <input type="hidden" name="model_id" id="model_id" value="<?php echo $modelRows['model_id'] ?>">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-4 panel columns">
                        <label for="">Sale Price:</label>
                        <input type="text" name="sale_price" id="sale_price">
                    </div>
                    <div class="large-4 panel columns">
                        <label for="">Max. Discount:</label>
                        <input type="text" name="max_discount" id="max_discount">
                    </div>
                    <div class="large-4 panel columns">
                        <label for="">Min. Advance:</label>
                        <input type="text" name="min_advance" id="min_advance">
                    </div>

                    <div class="large-12 panel columns">
                        <div class="alert-box info radius">Entered By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>,
                            certify that the above information is true and correct</div>
                        <button type="submit" name="submit" class="button highlight radius">Submit</button>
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
        var sale_price = $("#sale_price").val();
        var max_discount = $("#max_discount").val();
        var min_advance = $("#min_advance").val();

        if (sale_price == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter price...!</span>");
            $("#sale_price").focus();
            return false;
        } else if (max_discount == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter max. discount...!</span>");
            $("#max_discount").focus();
            return false;
        } else if (min_advance == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter min. advance...!</span>");
            $("#min_advance").focus();
            return false;
        } else {
            return true;
        }
    }
</script>