<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Edit Product:</h3>
    <?php

    if (isset($_GET['id'])) {

        $productQuery = "SELECT * FROM products WHERE id=:id LIMIT 1";
        $productSql = $db->prepare($productQuery);
        $productSql->execute(array(':id' => $_GET['id']));
        $productCount = $productSql->rowCount();
        if ($productCount == 0) {
            echo "<div class='alert-box alert'>Product Not Found</div>";
        } else {
            if (isset($_POST['submit'])) {

                $sale_type = $_POST['sale_type'];
                $model_id = $_POST['model_id'];
                $engineNumber = $_POST['engineNumber'];
                $frameNumber = $_POST['frameNumber'];
                $registration_number = $_POST['registration_number'];
                $sale_price = $_POST['sale_price'];
                $max_discount = $_POST['max_discount'];
                $agent_id = $_POST['agent_id'];
                $remarks = $_POST['remarks'];
                $min_advance = $_POST['min_advance'];
                $conditions = $_POST['conditions'];
                $container_number = $_POST['container_number'];
                $status = $_POST['status'];
                $name = $_POST['name'];
                $color = $_POST['color'];
                $built_year = $_POST['built_year'];

                try {

                    $updateProduct = $db->prepare("UPDATE products SET                    
                    sale_type=:sale_type, min_advance=:min_advance, remarks=:remarks, name=:name, color=:color, engine_no=:engine_no, frame_no=:frame_no, registration_number=:registration_number, sale_price=:sale_price,
                    max_discount=:max_discount, built_year=:built_year, agent_id=:agent_id, conditions=:conditions, status=:status, container_number=:container_number, model_id=:model_id
                    WHERE id=:id LIMIT 1");

                    $updateProduct->execute(array(
                        ':sale_type' => $sale_type,
                        ':min_advance' => $min_advance,
                        ':remarks' => $remarks,
                        ':name' => $name,
                        ':color' => $color,
                        ':built_year' => $built_year,
                        ':engine_no' => $engineNumber,
                        ':frame_no' => $frameNumber,
                        ':registration_number' => $registration_number == '' ? null : $registration_number,
                        ':sale_price' => $sale_price,
                        ':max_discount' => $max_discount,
                        ':agent_id' => $agent_id,
                        ':conditions' => $conditions,
                        ':status' => $status,
                        ':container_number' => $container_number,
                        ':model_id' => $model_id,
                        ':id' => $_GET['id'],
                    ));

                    echo "<div class='alert-box succes'>Update Successful</div>";
                    echo "<script>window.location='" . $siteurl . "/staff/view-products';</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }

            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($productRows as $productRows) {
    ?>

                <form action="" method="post" onsubmit="return validateForm();">
                    <input type="hidden" name="old_sale_type" id="old_sale_type" value="<?php echo $productRows['sale_type']; ?>">
                    <input type="hidden" name="old_sale_type" id="old_sale_type" value="<?php echo $productRows['sale_type']; ?>">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-12 panel columns">

                        <div class="large-6 columns">
                            <label for="">Model:</label>
                            <select name="model_id" id="model_id">
                                <?php
                                $modelQuery = "SELECT * FROM models ORDER BY model_name";
                                $modelSql = $db->prepare($modelQuery);
                                $modelSql->execute();
                                $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($modelRows as $modelRows) {
                                    if ($modelRows['model_id'] == $productRows['model_id']) {
                                        echo "<option value='{$modelRows['model_id']}' selected>{$modelRows['model_name']}</option>";
                                    } else {
                                        echo "<option value='{$modelRows['model_id']}'>{$modelRows['model_name']}</option>";
                                    }
                                }
                                ?>
                            </select>
                            <br>
                        </div>
                        <div class="large-6 columns">
                            <label for="">Type:</label>
                            <select name="sale_type" id="sale_type">
                                <option value="fullcash" <?php if ($productRows['sale_type'] == "fullcash") {
                                                                echo "SELECTED";
                                                            } ?>>FULL-CASH</option>
                                <option value="installment" <?php if ($productRows['sale_type'] == "installment") {
                                                                echo "SELECTED";
                                                            } ?>>INSTALLMENT
                                </option>
                            </select>
                        </div>

                        <hr>
                        <div class="large-4 columns">
                            <label for="">Model Name:</label>
                            <input type="text" name="name" id="name" value="<?php echo $productRows['name']; ?>" readonly>
                        </div>
                        <div class="large-4 columns">
                            <label for="">Color:</label>
                            <input type="text" name="color" id="color" value="<?php echo $productRows['color']; ?>" readonly>
                        </div>
                        <div class="large-4 columns">
                            <label for="">Built Year:</label>
                            <input type="text" name="built_year" id="built_year" value="<?php echo $productRows['built_year']; ?>" readonly>
                        </div>
                        <hr>

                        <div class="large-4 columns">
                            <label for="">Engine Number:</label>
                            <input type="text" name="engineNumber" id="engineNumber" value="<?php echo $productRows['engine_no']; ?>">
                        </div>
                        <div class="large-4 columns">
                            <label for="">Chasis Number:</label>
                            <input type="text" name="frameNumber" id="frameNumber" value="<?php echo $productRows['frame_no']; ?>">
                        </div>
                        <div class="large-4 columns">
                            <label for="">Registration # (AA0A-C-0001 | AA0A-P-0001):</label>
                            <input type="text" name="registration_number" id="registration_number" oninput="this.value = this.value.toUpperCase()" value="<?php echo $productRows['registration_number']; ?>">
                        </div>


                        <div class="large-4 columns">
                            <label for="">Cash Price:</label>
                            <input type="text" name="sale_price" id="sale_price" value="<?php echo $productRows['sale_price']; ?>">
                        </div>
                        <div class="large-4 columns">
                            <label for="">Max Discount:</label>
                            <input type="text" name="max_discount" id="max_discount" value="<?php echo $productRows['max_discount']; ?>">
                        </div>
                        <div class="large-4 columns">
                            <label for="">Min. Advance:</label>
                            <input type="text" name="min_advance" id="min_advance" value="<?php echo $productRows['min_advance']; ?>">
                        </div>

                        <div class="large-4 columns">
                            <label for="">Container #:</label>
                            <input type="text" name="container_number" id="container_number" value="<?php echo $productRows['container_number']; ?>">
                        </div>
                        <div class="large-4 columns">
                            <label for="">Location:</label>
                            <select name="agent_id" id="agent_id">
                                <?php
                                $agentQuery = "SELECT * FROM locations ORDER BY id ASC";
                                $locationsql = $db->prepare($agentQuery);
                                $locationsql->execute();
                                $agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($agentRows as $agentRows) {
                                    if ($agentRows['id'] == $productRows['agent_id']) {
                                        echo "<option value='{$agentRows['id']}' selected>{$agentRows['name']}</option>";
                                    } else {
                                        echo "<option value='{$agentRows['id']}'>{$agentRows['name']}</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="large-4 columns">
                            <label for="">Remarks:</label>
                            <input type="text" name="remarks" id="remarks" value="<?php echo $productRows['remarks']; ?>">
                        </div>
                        <hr>

                        <div class="large-6 columns">
                            <label for="">Condition:</label>
                            <select name="conditions" id="conditions">
                                <option value="new" <?php if ($productRows['conditions'] == "new") {
                                                        echo "SELECTED";
                                                    } ?>>New</option>
                                <option value="used" <?php if ($productRows['conditions'] == "used") {
                                                            echo "SELECTED";
                                                        } ?>>Used </option>
                                <option value="damaged" <?php if ($productRows['conditions'] == "damaged") {
                                                            echo "SELECTED";
                                                        } ?>> Damaged</option>
                                <option value="unknown" <?php if ($productRows['conditions'] == "unknown") {
                                                            echo "SELECTED";
                                                        } ?>> Unknown</option>
                            </select>
                        </div>

                        <div class="large-6 columns">
                            <label for="">Status:</label>
                            <select name="status" id="status">
                                <option value="draft" <?php if ($productRows['status'] == "draft") {
                                                            echo "SELECTED";
                                                        } ?>>Draft</option>
                                <option value="container" <?php if ($productRows['status'] == "container") {
                                                                echo "SELECTED";
                                                            } ?>>Container</option>
                                <option value="arrived" <?php if ($productRows['status'] == "arrived") {
                                                            echo "SELECTED";
                                                        } ?>>Arrived</option>
                                <option value="available" <?php if ($productRows['status'] == "available") {
                                                                echo "SELECTED";
                                                            } ?>>Available</option>
                                <option value="booked" <?php if ($productRows['status'] == "booked") {
                                                            echo "SELECTED";
                                                        } ?>>Booked</option>
                                <option value="sold" <?php if ($productRows['status'] == "sold") {
                                                            echo "SELECTED";
                                                        } ?>>Sold</option>
                                <option value="dispatched" <?php if ($productRows['status'] == "dispatched") {
                                                                echo "SELECTED";
                                                            } ?>>Dispatched</option>
                                <option value="released" <?php if ($productRows['status'] == "released") {
                                                                echo "SELECTED";
                                                            } ?>>Released</option>
                                <option value="damaged" <?php if ($productRows['status'] == "damaged") {
                                                            echo "SELECTED";
                                                        } ?>>Damaged</option>
                                <option value="unknown" <?php if ($productRows['status'] == "unknown") {
                                                            echo "SELECTED";
                                                        } ?>>Unknown</option>

                            </select>
                        </div>
                    </div>

                    <div class="large-12 panel columns">
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                        <button type="submit" name="submit" class="button highlight radius">Update</button>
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

<script>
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

        $('#registration_number').mask('AA0A-A0000');

        var conditions = $('#conditions').val();

        if (conditions == "new") {
            $("#status").val("available").change();

            $('#sale_price').attr('readonly', true);
            $('#max_discount').attr('readonly', true);
            $('#min_advance').attr('readonly', false);
        } else if (conditions == "damaged") {
            $("#status").val("damaged").change();

            $('#sale_price').attr('readonly', false);
            $('#max_discount').attr('readonly', false);
            $('#min_advance').attr('readonly', false);
        } else {
            $('#sale_price').attr('readonly', false);
            $('#max_discount').attr('readonly', false);
            $('#min_advance').attr('readonly', false);
        }
    });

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

                    $("#name").val(mod.model_name);
                    $("#built_year").val(mod.built_year);
                    $("#color").val(mod.color);

                    $("#sale_price").val(mod.sale_price);
                    $("#max_discount").val(mod.max_discount);
                    $("#min_advance").val(mod.min_advance);
                });
            }
        });
    });

    $('#conditions').on('change', function() {
        var conditions = this.options[this.selectedIndex].value;

        if (conditions == "new") {
            $("#status").val("available").change();

            $('#sale_price').attr('readonly', true);
            $('#max_discount').attr('readonly', true);
            $('#min_advance').attr('readonly', false);
        } else if (conditions == "damaged") {
            $("#status").val("damaged").change();

            $('#sale_price').attr('readonly', false);
            $('#max_discount').attr('readonly', false);
            $('#min_advance').attr('readonly', false);
        } else {
            $('#sale_price').attr('readonly', false);
            $('#max_discount').attr('readonly', false);
            $('#min_advance').attr('readonly', false);
        }
    });


    function validateForm() {
        var old_sale_type = $("#old_sale_type").val();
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
        var conditions = $("#conditions").val();
        var status = $("#status").val();

        if (sale_type == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select type...!</span>");
            $("#sale_type").focus();
            return false;
        } else if (model_id == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select model...!</span>");
            $("#model_id").focus();
            return false;
        } else if (agent_id == '') {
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
        } else if (conditions == 'used' && registration_number == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter registration number for used product...!</span>");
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
        } else if ((status == 'booked' || status == 'sold' || status == 'dispatched' || status == 'released') && (old_sale_type != sale_type)) {
            $("#info-box").empty().addClass("info-box").html("<span>Cannot change sales type (" + old_sale_type + " to " + sale_type + ") for " + status + " products...!</span>");
            $("#sale_type").focus();
            return false;
        } else {
            return true;
        }
    }
</script>