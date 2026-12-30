<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}
?>
<div class="row">
    <div class="large-12 columns">
        <h4><i class="fa fa-motorcycle"></i>Product Change</h4>
        <?php

        if (isset($_GET['id'])) {
            $memberQuery = "SELECT mem.*, 
            modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
            loc.name as location, 
            staff.fullname as staffName, 
            cop.financer_name, 
            pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
            FROM members as mem
            LEFT JOIN models as modl on mem.model_id = modl.model_id
            LEFT JOIN member_products as mempro on mem.id = mempro.member_id
            LEFT JOIN products as pro on mempro.product_id = pro.id
            LEFT JOIN locations as loc on mem.agent_id = loc.id
            LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
            LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
            WHERE mem.id=:member_id
            LIMIT 1";
            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute(array(':member_id' => $_GET['id']));
            $memberCount = $memberSql->rowCount();
            if ($memberCount == 0) {
                echo "<div class='label alert'><h2>Sorry Customer Not Found</h2></div>";
            } else {
                try {
                    $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($memberRows as $memberRows) {

                        if (empty($memberRows['member_product_id'])) {

                            if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {
                                $changeDate = (date("Y-m-d H:i:s"));
                                $model_id = ($_POST['model_id']);
                                $new_model_name = ($_POST['new_model_name']);
                                $new_sale_price = ($_POST['new_sale_price']);

                                try {
                                    $bookingQuery = "UPDATE members SET status=:status, model_id=:model_id, sale_price=:sale_price, max_discount=:max_discount, min_advance=:min_advance WHERE id=:member_id";
                                    $bookingSql = $db->prepare($bookingQuery);
                                    $bookingSql->execute(array(
                                        ':status' => 'booked',
                                        ':model_id' => $model_id,
                                        ':sale_price' => $new_sale_price,
                                        ':max_discount' => 0,
                                        ':min_advance' => 0,
                                        ':member_id' => $_GET['id']
                                    ));

                                    $remarks = "{$memberRows['fullname']} - model change from : {$memberRows['model_name']} - to : {$new_model_name} by {$_SESSION['staffname']} on {$changeDate}";

                                    $remarkQuery = "INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)";
                                    $remarkSql = $db->prepare($remarkQuery);
                                    $remarkSql->execute(array(
                                        ':remarks' => $remarks,
                                        ':created_date' => $changeDate,
                                        ':created_by' => $_SESSION['staffname'],
                                        ':member_id' => $_GET['id']
                                    ));


                                    echo "<div class='alert-box success'>Product Model Changed Successfully</div>";
                                    echo "<script>window.location='" . $siteurl . "customer/" . $_GET['id'] . "';</script>";
                                } catch (PDOException $e) {
                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                }
                            }
                            $_SESSION['key'] = mt_rand(1, 1000);
        ?>

                            <fieldset class="large-4 panel columns">
                                <legend>BOOKING DETAILS</legend>
                                <span>Booked Date : <b><?php echo $memberRows['booked_date'] ?></b></span><br>
                                <span>Type : <b><?php echo $memberRows['type'] ?></b></span><br>
                                <span>Status : <b><?php echo $memberRows['status'] ?></b></span><br>
                                <span>Booked By : <b><?php echo $memberRows['staffName'] ?></b></span><br>
                            </fieldset>
                            <fieldset class="large-4 panel columns">
                                <legend>CUSTOMER DETAILS</legend>
                                <span>Name : <b><?php echo $memberRows['fullname'] ?></b></span><br>
                                <span>ID Card # : <b><?php echo $memberRows['id_no'] ?></b></span><br>
                                <span>Contact # : <b><?php echo $memberRows['contact_no'] ?></b></span><br>
                                <span>Address : <b><?php echo $memberRows['address'] ?></b></span><br>
                            </fieldset>
                            <fieldset class="large-4 panel columns">
                                <legend>MODEL DETAILS</legend>
                                <span>Name : <b><?php echo $memberRows['model_name'] ?></b></span><br>
                                <span>Year : <b><?php echo $memberRows['model_year'] ?></b></span><br>
                                <span>Color : <b><?php echo $memberRows['model_color'] ?></b></span><br>
                                <span style='color:red; font-weight: bold;'>NO PRODUCT ASSIGNED YET</span><br>
                            </fieldset>

                            <form method="post" onsubmit="return validateForm();">
                                <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
                                <input type="hidden" name="new_model_name" id="new_model_name">
                                <input type="hidden" name="new_sale_price" id="new_sale_price" value="<?php echo $memberRows['sale_price']; ?>">
                                <input type="hidden" name="member_product_id" id="member_product_id" value="<?php echo $memberRows['member_product_id']; ?>">
                                <div class='large-12 columns' id="info-box"></div>

                                <div class="large-12 panel columns">
                                    <fieldset style="color: blue">
                                        <div class="large-12 columns">
                                            <label for="">Date:</label>
                                            <input type="text" name="changeDate" id="changeDate" value="<?php echo date("Y-m-d H:i:s"); ?>">
                                        </div>

                                        <div class="large-12 columns">
                                            <label for="">Model:</label>
                                            <select name="model_id" id="model_id">
                                                <?php

                                                $productQuery = "SELECT loc.name as locationName, 
                                                modl.model_id, modl.model_name, modl.built_year, modl.color, modl.sale_price,    
                                                COUNT(pro.id) as stockQty, 
                                                (SELECT COUNT(id) FROM members as mem JOIN member_products as mempro on mem.id = mempro.member_id 
                                                WHERE mem.status IN ('booked', 'pending') AND mem.model_id=pro.model_id AND mem.conditions=pro.conditions) as soldQty, 
                                                (COUNT(pro.id) - (SELECT COUNT(id) FROM members as mem JOIN member_products as mempro on mem.id = mempro.member_id WHERE mem.status IN ('booked', 'pending') AND mem.model_id=pro.model_id AND mem.conditions=pro.conditions)) as availableQty 
                                                FROM products as pro 
                                                JOIN models as modl on pro.model_id = modl.model_id 
                                                JOIN locations as loc on pro.agent_id = loc.id 
                                                WHERE pro.status IN ('container', 'arrived', 'available') AND pro.booked=:booked AND pro.conditions=:conditions
                                                GROUP BY pro.agent_id, pro.model_id, pro.conditions 
                                                ORDER BY pro.model_id, pro.conditions";

                                                $productSql = $db->prepare($productQuery);
                                                $productSql->execute(array(':booked' => 'no', ':conditions' => $memberRows['conditions']));
                                                $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

                                                foreach ($productRows as $productRows) {
                                                    if ($productRows['model_id'] == $memberRows['model_id']) {
                                                        echo "<option value='{$productRows['model_id']}' selected>{$productRows['model_name']} | {$productRows['built_year']} | {$productRows['color']} | {$productRows['sale_price']} | Available : {$productRows['availableQty']}</option>";
                                                    } else {
                                                        if ($productRows['availableQty'] > 0) {
                                                            echo "<option value='{$productRows['model_id']}'>{$productRows['model_name']} | {$productRows['built_year']} | {$productRows['color']} | {$productRows['sale_price']} | Available : {$productRows['availableQty']}</option>";
                                                        }
                                                    }
                                                }
                                                ?>
                                            </select>
                                            <br>
                                        </div>
                                        <hr>

                                        <div class="large-12 columns">
                                            <div class="alert-box info radius">Product Change By: <?php echo $_SESSION['staffname']; ?></div>
                                            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                                            <button name="submit" id="sbtn" class="success button">Change</button>
                                        </div>
                                    </fieldset>
                                </div>
                            </form>
                        <?php
                        } else {

                            if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {
                                $old_product_id = ($memberRows['product_id']);
                                $member_product_id = ($memberRows['member_product_id']);

                                $changeDate = (date("Y-m-d H:i:s"));
                                $product_id = ($_POST['product_id']);
                                $new_engine_no = ($_POST['new_engine_no']);
                                $new_model_id = ($_POST['new_model_id']);
                                $new_sale_price = ($_POST['new_sale_price']);

                                try {

                                    $newProductQuery = "UPDATE products SET status=:status, booked=:booked, booked_date=:booked_date, user=:member_id WHERE id=:product_id";
                                    $newProductSql = $db->prepare($newProductQuery);
                                    $newProductSql->execute(array(
                                        ':status' => 'booked',
                                        ':booked' => 'yes',
                                        ':member_id' => $_GET['id'],
                                        ':booked_date' => $changeDate,
                                        ':product_id' => $product_id
                                    ));


                                    $bookingQuery = "UPDATE members SET status=:status, model_id=:model_id, sale_price=:sale_price, max_discount=:max_discount, min_advance=:min_advance WHERE id=:member_id";
                                    $bookingSql = $db->prepare($bookingQuery);
                                    $bookingSql->execute(array(
                                        ':status' => 'booked',
                                        ':model_id' => $new_model_id,
                                        ':sale_price' => $new_sale_price,
                                        ':max_discount' => 0,
                                        ':min_advance' => 0,
                                        ':member_id' => $_GET['id']
                                    ));

                                    $assignProductQuery = "UPDATE member_products SET member_id=:member_id, product_id=:product_id WHERE member_product_id=:member_product_id";
                                    $assignProductSql = $db->prepare($assignProductQuery);
                                    $assignProductSql->execute(array(
                                        ':member_id' => $_GET['id'],
                                        ':product_id' => $product_id,
                                        ':member_product_id' => $member_product_id
                                    ));

                                    $remarks = "{$memberRows['fullname']} - product change from : {$memberRows['engine_no']} - to : {$new_engine_no} by {$_SESSION['staffname']} on {$changeDate}";

                                    $remarkQuery = "INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)";
                                    $remarkSql = $db->prepare($remarkQuery);
                                    $remarkSql->execute(array(
                                        ':remarks' => $remarks,
                                        ':created_date' => $changeDate,
                                        ':created_by' => $_SESSION['staffname'],
                                        ':member_id' => $_GET['id']
                                    ));

                                    //RELEASE OLD PRODUCT AND OLD MEMBER STATUS CHANGE//
                                    $oldProductQuery = "UPDATE products SET status=:status, booked=:booked, user=:member_id, booked_date=:booked_date WHERE id=:product_id";
                                    $oldProductSql = $db->prepare($oldProductQuery);
                                    $oldProductSql->execute(array(
                                        ':status' => 'available',
                                        ':booked' => 'no',
                                        ':member_id' => NULL,
                                        ':booked_date' => NULL,
                                        ':product_id' => $old_product_id
                                    ));

                                    echo "<div class='alert-box success'>Product Change Successfully</div>";
                                    echo "<script>window.location='" . $siteurl . "customer/" . $_GET['id'] . "';</script>";
                                } catch (PDOException $e) {
                                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                                }
                            }
                            $_SESSION['key'] = mt_rand(1, 1000);
                        ?>
                            <fieldset class="large-3 panel columns">
                                <legend>BOOKING DETAILS</legend>
                                <span>Booked Date : <b><?php echo $memberRows['booked_date'] ?></b></span><br>
                                <span>Type : <b><?php echo $memberRows['type'] ?></b></span><br>
                                <span>Status : <b><?php echo $memberRows['status'] ?></b></span><br>
                                <span>Booked By : <b><?php echo $memberRows['staffName'] ?></b></span><br>
                            </fieldset>
                            <fieldset class="large-3 panel columns">
                                <legend>CUSTOMER DETAILS</legend>
                                <span>Name : <b><?php echo $memberRows['fullname'] ?></b></span><br>
                                <span>ID Card # : <b><?php echo $memberRows['id_no'] ?></b></span><br>
                                <span>Contact # : <b><?php echo $memberRows['contact_no'] ?></b></span><br>
                                <span>Address : <b><?php echo $memberRows['address'] ?></b></span><br>
                            </fieldset>
                            <fieldset class="large-6 panel columns">
                                <legend>PRODUCT DETAILS</legend>
                                <span>Name : <b><?php echo $memberRows['model'] ?></b></span><br>
                                <span>Engine # : <b><?php echo $memberRows['engine_no'] ?></b></span><br>
                                <span>Frame # : <b><?php echo $memberRows['frame_no'] ?></b></span><br>
                                <span>Color : <b><?php echo $memberRows['color'] ?></b></span><br>
                            </fieldset>

                            <form method="post" onsubmit="return validateForm();">
                                <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
                                <input type="hidden" name="new_engine_no" id="new_engine_no">
                                <input type="hidden" name="new_model_id" id="new_model_id">
                                <input type="hidden" name="new_sale_price" id="new_sale_price" value="<?php echo $memberRows['sale_price']; ?>">
                                <input type="hidden" name="member_product_id" id="member_product_id" value="<?php echo $memberRows['member_product_id']; ?>">
                                <div class='large-12 columns' id="info-box"></div>



                                <div class="large-12 panel columns">
                                    <fieldset style="color: blue">

                                        <div class="large-12 columns">
                                            <label for="">Date:</label>
                                            <input type="text" name="changeDate" id="changeDate" value="<?php echo date("Y-m-d H:i:s"); ?>">
                                        </div>

                                        <div class="large-12 columns">
                                            <label for="">Product:</label>
                                            <select name="product_id" id="product_id">
                                                <option value="" selected>--- Select Product ---</option>
                                                <?php
                                                $proQuery = "SELECT pro.*, loc.name as productLocation                                    
                                                FROM products as pro                                    
                                                LEFT JOIN locations as loc on pro.agent_id = loc.id                                    
                                                WHERE pro.status  = 'available' AND pro.booked=:booked AND pro.conditions=:conditions
                                                ORDER BY pro.name, pro.color";

                                                $proSql = $db->prepare($proQuery);
                                                $proSql->execute(array(':booked' => 'no', ':conditions' => $memberRows['conditions']));
                                                $proRows = $proSql->fetchAll(PDO::FETCH_ASSOC);

                                                foreach ($proRows as $proRows) {
                                                    echo "<option value='{$proRows['id']}'>{$proRows['name']} | {$proRows['engine_no']} | {$proRows['frame_no']} | ({$proRows['productLocation']})</option>";
                                                }
                                                ?>
                                            </select>
                                            <br>
                                        </div>
                                        <hr>

                                        <div class="large-12 columns">
                                            <div class="alert-box info radius">Product Change By: <?php echo $_SESSION['staffname']; ?></div>
                                            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                                            <button name="submit" id="sbtn" class="success button">Change</button>
                                        </div>
                                    </fieldset>
                                </div>
                            </form>

        <?php
                        }
                    }
                } catch (PDOException $e) {
                    echo "<div class='label alert radius'>Db Error</div>";
                }
            }
        }
        ?>
    </div>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>

<script type="text/javascript">
    $(document).ready(function() {

        $('*[name=changeDate]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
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
                    $("#new_model_name").val(mod.model_name);
                    $("#new_sale_price").val(mod.sale_price);

                    console.log(mod.sale_price);
                });
            }
        });
    });


    $('#product_id').on('change', function() {
        var product_id = this.options[this.selectedIndex].value;
        var url = "<?php echo $siteurl; ?>apifuntions.php?type=getProductById&id=" + product_id + "";

        $.ajax({
            type: "GET",
            url: url,
            data: $(this).serialize(),
            success: function(response) {
                var result = JSON.parse(response);
                $.each(result, function(i, mod) {
                    $("#new_model_id").val(mod.model_id);
                    $("#new_sale_price").val(mod.sale_price);
                });
            }
        });
    });

    function validateForm() {
        var member_product_id = $("#member_product_id").val();
        var model_id = $("#model_id").val();
        var product_id = $("#product_id").val();

        if (member_product_id == '' && model_id == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select model...!</span>");
            return false;
        } else if (member_product_id != '' && product_id == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select product...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>