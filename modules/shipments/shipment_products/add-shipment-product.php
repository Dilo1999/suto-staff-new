<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Products To Shipment:</h3>
    <?php

    if (isset($_GET['id'])) {
        $shipmentQuery = "SELECT * FROM shipments WHERE shipment_id=:shipment_id LIMIT 1";
        $shipmentSql = $db->prepare($shipmentQuery);
        $shipmentSql->execute(array(':shipment_id' => $_GET['id']));
        $shipmentCount = $shipmentSql->rowCount();

        if ($shipmentCount == 0) {
            echo "<div class='large-12 columns info-box'><span>Shipment Not Found</div>";
        } else {
            $shipmentRows = $shipmentSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($shipmentRows as $shipmentRows) {

                if (isset($_POST['submit'])) {
                    $shipment_id = $_POST['shipment_id'];

                    $model_id = $_POST['model_id'];
                    $model_name = $_POST['model_name'];
                    $model_color = $_POST['model_color'];
                    $model_year = $_POST['model_year'];

                    $engine_no = $_POST['engine_no'];
                    $frame_no = $_POST['frame_no'];
                    $sale_price = $_POST['sale_price'];
                    $max_discount = $_POST['max_discount'];
                    $remarks = $_POST['remarks'];
                    $min_advance = $_POST['min_advance'];
                    $container_number = $_POST['container_number'];

                    $status = "draft";
                    $agent_id = '15'; //On_Shipment
                    $conditions = 'new';

                    if ($model_name == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter model name...!</span></div>";
                    } else if ($model_color == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter color...!</span></div>";
                    } else if ($model_year == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter built year...!</span></div>";
                    } else if ($engine_no == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter engine #...!</span></div>";
                    } else if ($frame_no == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter frame #...!</span></div>";
                    } else if ($sale_price == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter price...!</span></div>";
                    } else if ($max_discount == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter max discount...!</span></div>";
                    } else if ($min_advance == "") {
                        echo "<div class='large-12 columns info-box'><span>Please enter min advance...!</span></div>";
                    } else {

                        $checkQuery = "SELECT * FROM products WHERE (engine_no=:engine_no OR frame_no=:frame_no) AND conditions=:conditions";
                        $checkSql = $db->prepare($checkQuery);
                        $checkSql->execute(array(':engine_no' => $engine_no, ':frame_no' => $frame_no, ':conditions' => $conditions));
                        $checkCount = $checkSql->rowCount();
                        if ($checkCount == 1) {
                            echo "<div class='large-12 columns info-box'><span>Cycle already exist {$engine_no}/{$frame_no}...!</span></div>";
                        } else {
                            try {

                                $enterProductQuery = "INSERT INTO products(min_advance, name, color, sale_price, engine_no, frame_no, max_discount, built_year, agent_id, remarks, conditions, status, container_number, model_id, shipment_id)
                                VALUES(:min_advance, :name, :color, :sale_price, :engine_no, :frame_no, :max_discount, :built_year, :agent_id, :remarks, :conditions, :status, :container_number, :model_id, :shipment_id)";

                                $enterProductSql = $db->prepare($enterProductQuery);
                                $enterProductSql->execute(array(
                                    ':min_advance' => $min_advance,
                                    ':name' => $model_name,
                                    ':color' => $model_color,
                                    ':sale_price' => $sale_price,
                                    ':engine_no' => $engine_no,
                                    ':frame_no' => $frame_no,
                                    ':max_discount' => $max_discount,
                                    ':built_year' => $model_year,
                                    ':remarks' => $remarks,
                                    ':container_number' => $container_number,
                                    ':status' => $status,
                                    ':agent_id' => $agent_id,
                                    ':conditions' => $conditions,
                                    ':model_id' => $model_id,
                                    ':shipment_id' => $shipment_id,
                                ));

                                echo "<div class='large-12 columns success-box'><span>{$model_name} - {$engine_no} Has been added successfully</span></div>";
                                echo "<script>window.history.go(-2);</script>";
                            } catch (PDOException $e) {
                                echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                            }
                        }
                    }
                }

    ?>

                <fieldset class="large-12 panel columns">
                    <tr>
                        <td>Shipment # : <?php echo $shipmentRows['shipment_id']; ?></td><br>
                        <td>Shipment : <?php echo $shipmentRows['shipment_name']; ?></td><br>
                        <td>Date : <?php echo $shipmentRows['date']; ?></td><br>
                        <td>Estimated : <?php echo $shipmentRows['estimated_date']; ?></td><br>
                        <td>Status : <?php echo $shipmentRows['status'] ?></td><br>
                    </tr>
                </fieldset>
                <hr>

                <form action="" method="post" onsubmit="return validateForm();">
                    <input type="hidden" name="shipment_id" id="shipment_id" value="<?php echo $shipmentRows['shipment_id'] ?>">
                    <input type="hidden" name="model_name" id="model_name">
                    <input type="hidden" name="model_color" id="model_color">
                    <input type="hidden" name="model_year" id="model_year">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-12 panel columns">
                        <label for="">Model:</label>
                        <select name="model_id" id="model_id">
                            <option value="">Select</option>
                            <?php

                            $modelQuery = "SELECT * FROM models ORDER BY model_name";
                            $modelSql = $db->prepare($modelQuery);
                            $modelSql->execute();
                            $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($modelRows as $modelRows) {
                                echo "<option value='{$modelRows['model_id']}'>{$modelRows['model_name']}</option>";
                            }

                            ?>
                        </select>
                    </div>

                    <div class="large-4 panel columns">
                        <label for="">Sale Price:</label>
                        <input type="text" name="sale_price" id="sale_price" readonly>
                    </div>
                    <div class="large-4 panel columns">
                        <label for="">Max. Discount:</label>
                        <input type="text" name="max_discount" id="max_discount" readonly>
                    </div>
                    <div class="large-4 panel columns">
                        <label for="">Min. Advance:</label>
                        <input type="text" name="min_advance" id="min_advance" readonly>
                    </div>

                    <div class="large-4 panel columns">
                        <label for="">Container #:</label>
                        <input type="text" name="container_number" id="container_number" value="<?php echo $shipmentRows['container_number']; ?>" readonly>
                    </div>
                    <div class="large-4 panel columns">
                        <label for="">Engine Number:</label>
                        <input type="text" name="engine_no" id="engine_no">
                    </div>
                    <div class="large-4 panel columns">
                        <label for="">Chasis Number:</label>
                        <input type="text" name="frame_no" id="frame_no">
                    </div>

                    <div class="large-12 panel columns">
                        <label for="">Remarks:</label>
                        <input type="text" name="remarks">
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

<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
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
                    $("#model_year").val(mod.built_year);
                    $("#model_color").val(mod.color);

                    $("#sale_price").val(mod.sale_price);
                    $("#max_discount").val(mod.max_discount);
                    $("#min_advance").val(mod.min_advance);

                });
            }
        });
    });

    function validateForm() {
        var model_id = $("#model_id").val();
        var model_year = $("#model_year").val();
        var model_color = $("#model_color").val();

        var container_number = $("#container_number").val();
        var sale_price = $("#sale_price").val();
        var max_discount = $("#max_discount").val();
        var min_advance = $("#min_advance").val();
        var engine_no = $("#engine_no").val();
        var frame_no = $("#frame_no").val();


        if (model_id == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select model...!</span>");
            $("#model_id").focus();
            return false;
        } else if (model_year == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter built year...!</span>");
            $("#model_year").focus();
            return false;
        } else if (container_number == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter container number...!</span>");
            $("#container_number").focus();
            return false;
        } else if (model_color == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter color...!</span>");
            $("#model_color").focus();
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
            $("#info-box").empty().addClass("info-box").html("<span>Please enter min. advance...!</span>");
            $("#min_advance").focus();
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
</script>