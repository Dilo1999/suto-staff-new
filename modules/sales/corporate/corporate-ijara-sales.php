<?php
if (!defined('direct')) {
    die('Sorry');
}
if (!isset($_GET['id'])) {
    echo "<script>window.location='" . $siteurl . "available-products';</script>";
}
?>
<div class="large-12 columns">
    <h2 style='text-transform: uppercase;'><i class="fa fa-motorcycle"></i>CORPORATE IJARA SALES | <?php echo $_GET['action']; ?></h2>
    <?php

    if (isset($_POST['submit'])) {

        $blacklistQuery = "SELECT * FROM blacklist_customers WHERE id_no LIKE CONCAT('%', :id_no, '%')";
        $blacklistSql = $db->prepare($blacklistQuery);
        $blacklistSql->execute(array(':id_no' => $_POST['id_no']));
        $blacklistCount = $blacklistSql->rowCount();

        $productQuery = "SELECT * FROM products WHERE id=:product_id AND status != 'available'";
        $productSql = $db->prepare($productQuery);
        $productSql->execute(array(':product_id' => $_POST['product_id']));
        $productCount = $productSql->rowCount();


        if ($blacklistCount == 1) {
            echo "<div class='alert-box alert'>BLACK-LISTED CUSTOMER, DO NOT PROCESS THIS SALE...!</div>";
        } else if ($productCount == 1) {
            echo "<div class='alert-box alert'>BIKE IS NOT AVAILABLE NOW...!</div>";
        } else if (empty($_POST['ijara_plan_id']) || (int) $_POST['ijara_plan_id'] == 0) {
            echo "<div class='alert-box alert'>PLEASE CHOOSE AN IJARA PLAN BEFORE SUBMITTING...!</div>";
        } else {
            try {

                $model_id = (int) $_GET['id'];
                $fullname = ($_POST['fullname']);
                $id_no = ($_POST['id_no']);
                $contact_no = ($_POST['contact_no']);
                $address = ($_POST['address']);
                $guarantor_name = ($_POST['guarantor_name']);
                $guarantor_id = ($_POST['guarantor_id']);
                $guarantor_contact = ($_POST['guarantor_contact']);
                $guarantor_address = ($_POST['guarantor_address']);
                $alternative_name = ($_POST['alternative_name']);
                $alternative_contact = ($_POST['alternative_contact']);
                $alternative_id = ($_POST['alternative_id']);
                $alternative_relationship = ($_POST['alternative_relationship']);
                $zone = ($_POST['zone']);
                $island = ($_POST['island']);
                $team_name = ($_POST['team_name']);
                $staff_referral = ($_POST['staff_referral']);
                $collection_point = ($_POST['collection_point']);

                $sale_price = (float) ($_POST['sale_price']);
                $max_discount = (float) ($_POST['max_discount']);
                $min_advance = ($_POST['min_advance']);
                $installment_duration = ($_POST['installment_duration']);
                $booked_date = date("Y-m-d H:i:s");
                $conditions = ($_POST['conditions']);
                $model_price_id = ($_POST['model_price_id']);

                $agent_id = ($_SESSION['agent_id']);
                $registered_by = ($_SESSION['staff_id']);

                $financer_id = $_POST['financer_id'];
                $booking_expire_date = strtotime($_POST['booking_expire_date']);
                $booking_expire_date = date('Y-m-d H:i:s', $booking_expire_date);
                $status = 'pending';
                $sale_type = 'installment';
                $type = 'corporate';
                $promotion_id = (int) ($_POST['promotion_id']) == 0 ? NULL : (int) ($_POST['promotion_id']);
                $ijara_plan_id = (int) ($_POST['ijara_plan_id']) == 0 ? NULL : (int) ($_POST['ijara_plan_id']);

                $membersQuery = "INSERT Into members (conditions, fullname, id_no, contact_no, address, guarantor_name, guarantor_id, guarantor_contact, guarantor_address, zone, island, team_name, staff_referral, collection_point, sale_price, max_discount, min_advance, installment_duration, sale_date, booked_date, agent_id, type, status, registered_by, released, dispatched,  alternative_id, alternative_name, alternative_contact, alternative_relationship, booking_expire_date, financer_id, promotion_id, ijara_plan_id, model_id, sale_type, model_price_id)
                VALUES (:conditions, :fullname, :id_no, :contact_no, :address, :guarantor_name, :guarantor_id, :guarantor_contact, :guarantor_address, :zone, :island, :team_name, :staff_referral, :collection_point, :sale_price, :max_discount, :min_advance, :installment_duration, :sale_date, :booked_date, :agent_id, :type, :status, :registered_by, :released, :dispatched, :alternative_id, :alternative_name, :alternative_contact, :alternative_relationship, :booking_expire_date, :financer_id, :promotion_id, :ijara_plan_id, :model_id, :sale_type, :model_price_id)";

                $membersSql = $db->prepare($membersQuery);
                $membersSql->execute(array(
                    ':conditions' => $conditions,
                    ':fullname' => $fullname,
                    ':id_no' => $id_no,
                    ':contact_no' => $contact_no,
                    ':address' => $address,
                    ':guarantor_name' => $guarantor_name,
                    ':guarantor_id' => $guarantor_id,
                    ':guarantor_contact' => $guarantor_contact,
                    ':guarantor_address' => $guarantor_address,
                    ':zone' => $zone,
                    ':island' => $island,
                    ':team_name' => $team_name,
                    ':staff_referral' => $staff_referral,
                    ':collection_point' => $collection_point,

                    ':sale_price' => $sale_price,
                    ':max_discount' => $max_discount,
                    ':min_advance' => $min_advance,
                    ':installment_duration' => $installment_duration,
                    ':sale_date' => null,
                    ':booked_date' => $booked_date,
                    ':agent_id' => $agent_id,
                    ':promotion_id' => $promotion_id,
                    ':ijara_plan_id' => $ijara_plan_id,
                    ':status' => $status,
                    ':registered_by' => $registered_by,
                    ':released' => 'no',
                    ':dispatched' => 'no',
                    ':alternative_id' => $alternative_id,
                    ':alternative_name' => $alternative_name,
                    ':alternative_contact' => $alternative_contact,
                    ':alternative_relationship' => $alternative_relationship,

                    ':financer_id' => $financer_id,
                    ':booking_expire_date' => $booking_expire_date,

                    ':model_id' => $model_id,
                    ':sale_type' => $sale_type,
                    ':type' => $type,
                    ':model_price_id' => $model_price_id
                ));
                $lastCustomer = $db->lastInsertId();

                $product_id = (int) $_POST['product_id'];
                if ($product_id > 0) {
                    $assignQuery = "INSERT INTO member_products(member_id, product_id, created_date, created_by) VALUES(:member_id, :product_id, :created_date, :created_by)";
                    $assignSql = $db->prepare($assignQuery);
                    $assignSql->execute(array(
                        ':member_id' => $lastCustomer,
                        ':product_id' => $product_id,
                        ':created_date' => $booked_date,
                        ':created_by' => $_SESSION['staffname'],
                    ));

                    $proQuery = "UPDATE products SET status=:status, user=:member_id, booked=:booked, booked_date=:booked_date WHERE id=:product_id";
                    $proSql = $db->prepare($proQuery);
                    $proSql->execute(array(
                        ':status' => 'booked',
                        ':member_id' => $lastCustomer,
                        ':booked' => 'yes',
                        ':booked_date' => $booked_date,
                        ':product_id' => $product_id,
                    ));
                }

                echo "<div class='alert-box success'>Customer registered successfully for Ijara Sales</div>";
                echo "<script>window.location='" . $siteurl . "customer/" . $lastCustomer . "';</script>";
            } catch (PDOException $e) {
                echo "<div class='alert-box'>" . $e . "</div>";
            }
        }
    }
    $_SESSION['key'] = mt_rand(1, 1000);
    ?>

    <form action="" method="post" onsubmit="return validateForm();">
        <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
        <input type="hidden" name="conditions" id="conditions" value="<?php echo $_GET['action']; ?>">
        <div class='large-12 columns' id="info-box"></div>

        <div class="large-12 panel columns">
            <div class="large-3 columns">
                <fieldset style=" color: blue;">
                    <legend>Customer Details:</legend>
                    <hr>

                    <div class="large-12 columns">
                        <label for="">ID Card #:</label>
                        <input type="text" id="id_no" name="id_no">
                    </div>

                    <div class="large-12 columns">
                        <label for="">Full Name:</label>
                        <input type="text" id="fullname" name="fullname">
                    </div>

                    <div class="large-12 columns">
                        <label for="">Contct #:</label>
                        <input type="text" id="contact_no" name="contact_no">
                    </div>
                    <div class="large-12 columns">
                        <label for="">Address:</label>
                        <input type="text" id="address" name="address">
                    </div>
                </fieldset>
            </div>
            <div class="large-3 columns">
                <fieldset style=" color: blue;">
                    <legend>Guarantor Information</legend>
                    <hr>

                    <div class="large-12 columns">
                        <label for="">ID Card #:</label>
                        <input type="text" id="guarantor_id" name="guarantor_id">
                    </div>

                    <div class="large-12 columns">
                        <label for="">Full Name:</label>
                        <input type="text" name="guarantor_name" id="guarantor_name">
                    </div>

                    <div class="large-12 columns">
                        <label for="">Contct #:</label>
                        <input type="text" id="guarantor_contact" name="guarantor_contact">
                    </div>
                    <div class="large-12 columns">
                        <label for="">Address:</label>
                        <input type="text" name="guarantor_address" id="guarantor_address">
                    </div>
                </fieldset>
            </div>
            <div class="large-3 columns">
                <fieldset style="color: blue">
                    <legend>Alternative Customer Details:</legend>
                    <hr>

                    <div class="large-12 columns">
                        <label for="">ID Card #:</label>
                        <input type="text" id="alternative_id" name="alternative_id">
                    </div>

                    <div class="large-12 columns">
                        <label for="">Full Name:</label>
                        <input type="text" id="alternative_name" name="alternative_name">
                    </div>

                    <div class="large-12 columns">
                        <label for="">Contct #:</label>
                        <input type="text" id="alternative_contact" name="alternative_contact">
                    </div>
                    <div class="large-12 columns">
                        <label for="">Relationship:</label>
                        <input type="text" id="alternative_relationship" name="alternative_relationship">
                    </div>
                </fieldset>
            </div>
            <div class="large-3 columns">
                <fieldset style=" color: blue;">
                    <legend>Zone/Island/Team Details:</legend>
                    <hr>
                    <div class="large-6 columns">
                        <label for="">Zone:</label>
                        <input type="text" id="zone" name="zone">
                    </div>
                    <div class="large-6 columns">
                        <label for="">Island</label>
                        <input type="text" id="island" name="island">
                    </div>
                    <div class="large-12 columns">
                        <label for="">Team:</label>
                        <select name="team_name">
                            <option value="">Select</option>
                            <?php
                            $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
                            $locationsSql = $db->prepare($locationsQuery);
                            $locationsSql->execute();
                            $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($locationsRows as $locationsRows) {
                            ?>
                                <option value="<?php echo $locationsRows['name']; ?>" <?php if ($locationsRows['id'] == $_SESSION['agent_id']) {
                                                                                            echo "selected";
                                                                                        } ?>>
                                    <?php echo $locationsRows['name']; ?>
                                </option>
                            <?php
                            }
                            ?>
                        </select>
                        <br>
                    </div>
                    <div class="large-12 columns">
                        <label for="">Referral:</label>
                        <select name="staff_referral" id="staff_referral">
                            <option value="">Select</option>
                            <?php
                            $staffQuery = "SELECT * FROM sales_staff WHERE status = '1' ORDER BY fullname ASC";
                            $staffSql = $db->prepare($staffQuery);
                            $staffSql->execute();
                            $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($staffRows as $staffRows) {
                            ?>
                                <option value="<?php echo $staffRows['fullname']; ?>" <?php if ($staffRows['fullname'] == $_SESSION['staffname']) {
                                                                                            echo "selected";
                                                                                        } ?>>
                                    <?php echo $staffRows['fullname']; ?>
                                </option>
                            <?php
                            }
                            ?>
                        </select>
                        <br>
                    </div>

                    <div class="large-12 columns">
                        <label for="">Collection Point:</label>
                        <select name="collection_point" id="collection_point">
                            <option value="">Select</option>
                            <?php
                            $locQuery = "SELECT * FROM locations WHERE status = '1' AND type = 'showroom' ORDER BY name ASC";
                            $locSql = $db->prepare($locQuery);
                            $locSql->execute();
                            $locRows = $locSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($locRows as $locRows) {
                            ?>
                                <option value="<?php echo $locRows['id']; ?>">
                                    <?php echo $locRows['name']; ?>
                                </option>
                            <?php
                            }
                            ?>
                        </select>
                        <br>
                    </div>
                </fieldset>
            </div>
        </div>

        <div class="large-12 panel columns">
            <?php
            $modelQuery = "SELECT modl.*, modlp.sale_price, modlp.max_discount, modlp.min_advance, modlp.model_price_id
            FROM models as modl
            JOIN model_prices as modlp on modl.model_id = modlp.model_id AND modlp.status = 1
            WHERE modl.model_id=:model_id 
            LIMIT 1";

            $modelSql = $db->prepare($modelQuery);
            $modelSql->execute(array(':model_id' => $_GET['id']));
            $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($modelRows as $modelRows) {
            ?>
                <input type="hidden" name="model_sale_price" id="model_sale_price" value="<?php echo $modelRows['sale_price']; ?> ">
                <input type="hidden" name="model_max_discount" id="model_max_discount" value="<?php echo $modelRows['max_discount']; ?> ">
                <input type="hidden" name="model_min_advance" id="model_min_advance" value="<?php echo $modelRows['min_advance']; ?> ">
                <input type="hidden" name="model_price_id" id="model_price_id" value="<?php echo $modelRows['model_price_id']; ?> ">

                <div class="large-4 columns">
                    <fieldset style="color: blue; height: 310px; font-size:12px">
                        <legend>Model/Product Details:</legend>
                        <hr>
                        Model : <?php echo $modelRows['model_name']; ?><br>
                        Price : <?php echo $modelRows['sale_price']; ?><br>
                        Max. Discount : <?php echo $modelRows['max_discount']; ?><br>
                        Min. Advance : <?php echo $modelRows['min_advance']; ?><br>
                        <hr>
                        <label for="">Available Products:</label>
                        <select name="product_id" id="product_id">
                            <option value="0" selected>--- Choose Product ---</option>
                            <?php
                            $proQuery = "SELECT pro.*, loc.name as locationName 
                            FROM products as pro
                            JOIN locations as loc on pro.agent_id = loc.id                         
                            WHERE pro.model_id=:model_id AND pro.conditions=:conditions AND pro.sale_type='installment' AND pro.status='available' AND pro.booked='no' 
                            ORDER BY pro.name, pro.color ASC";

                            $proSql = $db->prepare($proQuery);
                            $proSql->execute(array(':model_id' => $modelRows['model_id'], ':conditions' => $_GET['action']));
                            $proRows = $proSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($proRows as $proRows) {
                                echo "<option value='{$proRows['id']}'>{$proRows['name']} | {$proRows['engine_no']} | {$proRows['locationName']} | ({$proRows['status']}) | ({$proRows['sale_type']})</option>";
                            }
                            ?>
                        </select>
                        <hr>

                        <label for="">Financer:</label>
                        <select name="financer_id" id="financer_id">
                            <option value="0" selected>--- Choose Financer ---</option>
                            <?php
                            $financerQuery = "SELECT * FROM financer WHERE status = '1' ORDER BY financer_name ASC";
                            $financerSql = $db->prepare($financerQuery);
                            $financerSql->execute();
                            $financerRows = $financerSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($financerRows as $financerRows) {
                                echo "<option value='" . $financerRows['financer_id'] . "'>{$financerRows['financer_name']} | {$financerRows['hold_days']} Days</option>";
                            }
                            ?>
                        </select>

                    </fieldset>
                </div>

                <div class="large-8 columns">

                    <fieldset style="color: blue; height: 310px;">
                        <legend>Ijara Sale Details:</legend>
                        <hr>

                        <div class="large-7 columns">

                            <div class="large-12 columns">
                                <label for="">Booking Expire Date:</label>
                                <input type="text" name="booking_expire_date" id="booking_expire_date" readonly="true">
                            </div>

                            <div class="large-12 columns" id="promoDiv">
                                <label for="">Available Promotion:</label>
                                <select name="promotion_id" id="promotion_id">
                                    <option value="0" selected>--- Choose Promotion ---</option>
                                    <?php
                                    $promoQuery = "SELECT promo.*
                                        FROM promotion_products as prpro
                                        JOIN promotions as promo on prpro.promotion_id=promo.promotion_id
                                        WHERE promo.status =:status AND prpro.model_id=:model_id
                                        ORDER BY promo.name ASC";

                                    $promoSql = $db->prepare($promoQuery);
                                    $promoSql->execute(array(':status' => 'active', ':model_id' => $_GET['id']));
                                    $promoRows = $promoSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($promoRows as $promoRows) {
                                        echo "<option value='" . $promoRows['promotion_id'] . "'>{$promoRows['promo_code']} - {$promoRows['discount']} Discount | {$promoRows['advance']} Advance</option>";
                                    }
                                    ?>
                                </select>
                                <br>
                            </div>

                            <div class="large-12 columns">
                                <label for="">Ijara Plan:</label>
                                <select name="ijara_plan_id" id="ijara_plan_id">
                                    <option value="0" selected>--- Choose Ijara Plan ---</option>
                                    <?php
                                    $planQuery = "SELECT plan_id, name FROM ijara_plans WHERE status='active' ORDER BY plan_id ASC";
                                    $planSql = $db->prepare($planQuery);
                                    $planSql->execute();
                                    $planRows = $planSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($planRows as $planRow) {
                                        echo "<option value='" . $planRow['plan_id'] . "'>" . htmlspecialchars($planRow['name']) . "</option>";
                                    }
                                    ?>
                                </select>
                                <br>
                            </div>

                            <div class=" large-6 columns">
                                <label for="">Sale Price:
                                    <input type="text" name="sale_price" id="sale_price" readonly>
                            </div>
                            <div class="large-6 columns">
                                <label for="">Installment duration</label>
                                <input type="text" id="installment_duration" name="installment_duration" value="36">
                            </div>
                            <div class=" large-6 columns">
                                <label for="">Max Discount: <span style="color:red;" id="max_discount_val"></span> Ruffiya</label>
                                <input type="text" name="max_discount" id="max_discount">
                            </div>
                            <div class="large-6 columns">
                                <label for="">Min. Advance: <span style="color:red;" id="min_advance_val"></span> Ruffiya</label>
                                <input type="text" name="min_advance" id="min_advance">
                            </div>
                        </div>

                        <div class="large-5 columns">
                            <div class="alert-box success radius" style="font-size: 18px; padding: 7px;">Final Price: <span id="final_price"></span> | Principle Amount: <span id="principle_amount"></span></div>
                            <div class="alert-box alert radius"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                            <button type="submit" name="submit" class="button highlight radius">Register</button>
                        </div>
                    </fieldset>
                </div>
            <?php
            }
            ?>
        </div>

    </form>

</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<script type="text/javascript">
    $(document).ready(function() {

        $('input[name="booking_expire_date"]').appendDtpicker({
            dateFormat: "YYYY-MM-DD",
            autodateOnStart: true,
            closeOnSelected: true,
            dateOnly: true,
        });


        $('#installment_duration').mask("00", {
            reverse: true
        });
        $('#max_discount').mask("###0.00", {
            reverse: true
        });
        $('#min_advance').mask("###0.00", {
            reverse: true
        });

        var conditions = $('#conditions').val();
        if (conditions == 'used') {
            $('#promoDiv').hide();

            var sale_price = 0;
            $('#final_price').text(sale_price);

            var principle_amount = 0;
            $('#principle_amount').text(principle_amount);

            var normal_max_discount = 0;
            $('#max_discount_val').text(normal_max_discount);
            $('#max_discount').val(normal_max_discount);

            var normal_min_advance = 0;
            $('#min_advance_val').text(normal_min_advance);
            $('#min_advance').val(normal_min_advance);

        } else {
            $('#promoDiv').show();

            var model_sale_price = $('#model_sale_price').val();
            $('#sale_price').val(model_sale_price);

            var model_max_discount = $('#model_max_discount').val();
            $('#max_discount_val').text(model_max_discount);
            $('#max_discount').val(model_max_discount);

            var model_min_advance = $('#model_min_advance').val();
            $('#min_advance_val').text(model_min_advance);
            $('#min_advance').val(model_min_advance);

            var final_price = model_sale_price - model_max_discount;
            $('#final_price').text(final_price);

            var principle_amount = model_sale_price - model_max_discount - model_min_advance;
            $('#principle_amount').text(principle_amount);
        }
    });

    $("#max_discount").keyup(function() {
        var productPrice = Number($("#sale_price").val());
        var max_discount = Number($("#max_discount").val());
        var amount = productPrice - max_discount;
        var amount = amount.toFixed(2);
        $('#final_price').text(amount);
    });

    $("#min_advance").keyup(function() {
        var productPrice = Number($("#sale_price").val());
        var max_discount = Number($("#max_discount").val());
        var min_advance = Number($("#min_advance").val());

        var final_price = productPrice - max_discount;
        var final_price = final_price.toFixed(2);
        $('#final_price').text(final_price);

        var principle_amount = productPrice - max_discount - min_advance;
        var principle_amount = principle_amount.toFixed(2);
        $('#principle_amount').text(principle_amount);
    });

    $('#product_id').on('change', function() {
        var product_id = this.options[this.selectedIndex].value;

        $('#promotion_id').val('0');
        $('#promotion_id').trigger('change');

        if (product_id > 0) {
            var url = "<?php echo $siteurl; ?>apifuntions.php?type=getProductById&id=" + product_id + "";
            $.ajax({
                type: "GET",
                url: url,
                data: $(this).serialize(),
                success: function(response) {
                    var result = JSON.parse(response);
                    $.each(result, function(i, mod) {

                        $("#sale_price").val(mod.sale_price);
                        $('#max_discount_val').text(mod.max_discount);
                        $('#max_discount').val(mod.max_discount);

                        $('#min_advance_val').text(mod.min_advance);
                        $('#min_advance').text(mod.min_advance);

                        var final_price = mod.sale_price - mod.max_discount;
                        $('#final_price').text(final_price);

                        var principle_amount = mod.sale_price - mod.max_discount - mod.min_advance;
                        $('#principle_amount').text(principle_amount);
                    });
                }
            });
        } else {
            var model_sale_price = $("#model_sale_price").val();
            var model_max_discount = $("#model_max_discount").val();
            var model_min_advance = $("#model_min_advance").val();

            $("#sale_price").val(model_sale_price);
            $('#max_discount_val').text(model_max_discount);
            $('#max_discount').val(model_max_discount);

            $('#min_advance_val').text(model_min_advance);
            $('#min_advance').text(model_min_advance);

            var final_price = model_sale_price - model_max_discount;
            $('#final_price').text(final_price);

            var principle_amount = model_sale_price - model_max_discount - model_min_advance;
            $('#principle_amount').text(principle_amount);
        }
    });

    $('#promotion_id').on('change', function() {
        var promotion_id = this.options[this.selectedIndex].value;

        if (promotion_id > 0) {
            var url = "<?php echo $siteurl; ?>apifuntions.php?type=getPromotionById&id=" + promotion_id + "";

            $.ajax({
                type: "GET",
                url: url,
                data: $(this).serialize(),
                success: function(response) {
                    var result = JSON.parse(response);
                    $.each(result, function(i, mod) {

                        var sale_price = $('#sale_price').val();
                        var normal_max_discount = $('#model_max_discount').val();
                        var normal_min_advance = $('#model_min_advance').val();

                        if (mod.discount > 0) {
                            var final_price = sale_price - mod.discount;
                            $('#max_discount_val').text(mod.discount);
                            $('#max_discount').val(mod.discount);
                            $('#final_price').text(final_price);

                            var principle_amount = sale_price - mod.discount - mod.advance;
                            $('#min_advance_val').text(mod.advance);
                            $('#min_advance').val(mod.advance);
                            $('#principle_amount').text(principle_amount);

                        } else {
                            var final_price = sale_price - normal_max_discount;
                            $('#max_discount_val').text(normal_max_discount);
                            $('#max_discount').val(normal_max_discount);
                            $('#final_price').text(final_price);

                            var principle_amount = sale_price - normal_max_discount - normal_min_advance;
                            $('#min_advance_val').text(normal_min_advance);
                            $('#min_advance').val(normal_min_advance);
                            $('#principle_amount').text(principle_amount);
                        }
                    });
                }
            });
        } else {
            var product_id = $('#product_id').val();
            if (product_id > 0) {
                var url = "<?php echo $siteurl; ?>apifuntions.php?type=getProductById&id=" + product_id + "";
                $.ajax({
                    type: "GET",
                    url: url,
                    data: $(this).serialize(),
                    success: function(response) {
                        var result = JSON.parse(response);
                        $.each(result, function(i, mod) {

                            $("#sale_price").val(mod.sale_price);
                            $('#max_discount_val').text(mod.max_discount);
                            $('#max_discount').val(mod.max_discount);
                            var final_price = mod.sale_price - mod.max_discount;
                            $('#final_price').text(final_price);

                            $('#min_advance_val').text(mod.min_advance);
                            $('#min_advance').val(mod.min_advance);
                            var principle_amount = mod.sale_price - mod.max_discount - mod.min_advance;
                            $('#principle_amount').text(principle_amount);
                        });
                    }
                });
            } else {
                var model_sale_price = $("#model_sale_price").val();
                var model_max_discount = $("#model_max_discount").val();
                var model_min_advance = $("#model_min_advance").val();

                $("#sale_price").val(model_sale_price);
                $('#max_discount_val').text(model_max_discount);
                $('#max_discount').val(model_max_discount);
                var final_price = model_sale_price - model_max_discount;
                $('#final_price').text(final_price);

                $('#min_advance_val').text(model_min_advance);
                $('#min_advance').val(model_min_advance);
                var principle_amount = model_sale_price - model_max_discount - model_min_advance;
                $('#principle_amount').text(principle_amount);
            }
        }
    });

    $('#financer_id').on('change', function() {
        var financer_id = this.options[this.selectedIndex].value;
        if (financer_id > 0) {
            var url = "<?php echo $siteurl; ?>apifuntions.php?type=getFinancerById&id=" + financer_id + "";
            $.ajax({
                type: "GET",
                url: url,
                data: $(this).serialize(),
                success: function(response) {
                    var result = JSON.parse(response);
                    $.each(result, function(i, mod) {

                        var booked_date = new Date();
                        var newDate = parseInt(booked_date.getDate()) + parseInt(mod.hold_days);
                        var booking_expire_date = new Date(booked_date.setDate(newDate));
                        $('*[name=booking_expire_date]').handleDtpicker('setDate', booking_expire_date);
                    });
                }
            });
        }
    });




    function validateForm() {
        var fullname = $("#fullname").val();
        var id_no = $("#id_no").val();
        var contact_no = $("#contact_no").val();
        var address = $("#address").val();

        var guarantor_name = $("#guarantor_name").val();
        var guarantor_id = $('#guarantor_id').val();
        var guarantor_contact = $("#guarantor_contact").val();
        var guarantor_address = $("#guarantor_address").val();

        var at_name = $("#alternative_name").val();
        var at_contact = $("#alternative_contact").val();
        var at_id = $('#alternative_id').val();

        var zone = $("#zone").val();
        var island = $("#island").val();
        var team_name = $("#team_name").val();
        var staff_referral = $("#staff_referral").val();
        var collection_point = $("#collection_point").val();

        var sale_price = $("#sale_price").val();
        var max_discount_val = Number($("#max_discount_val").text());
        var max_discount = Number($("#max_discount").val());
        var min_advance_val = Number($("#min_advance_val").text());
        var min_advance = Number($("#min_advance").val());
        var installment_duration = Number($("#installment_duration").val());

        var conditions = $("#conditions").val();
        var product_id = $("#product_id").val();
        var financer_id = $("#financer_id").val();
        var booking_expire_date = $("#booking_expire_date").val();
        var ijara_plan_id = $("#ijara_plan_id").val();

        if (fullname == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter full name...!</span>");
            return false;
        } else if (id_no == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter id card #...!</span>");
            return false;
        } else if (contact_no == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter contact #...!</span>");
            return false;
        } else if (address == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter address...!</span>");
            return false;
        } else if (guarantor_name == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor name...!</span>");
            return false;
        } else if (guarantor_id == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor id card #...!</span>");
            return false;
        } else if (guarantor_contact == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor contact #...!</span>");
            return false;
        } else if (guarantor_address == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor address...!</span>");
            return false;
        } else if (at_name == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter alternative contact, full name...!</span>");
            return false;
        } else if (at_contact == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter alternative contact, contact #...!</span>");
            return false;
        } else if (at_id == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter alternative contact, id card #...!</span>");
            return false;
        } else if (zone == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter zone...!</span>");
            return false;
        } else if (island == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter island...!</span>");
            return false;
        } else if (team_name == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select team name...!</span>");
            return false;
        } else if (staff_referral == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select referral staff...!</span>");
            return false;
        } else if (collection_point == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select collection point...!</span>");
            return false;
        } else if (installment_duration == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter duration...!</span>");
            return false;
        } else if (max_discount > max_discount_val) {
            $("#info-box").empty().addClass("info-box").html("<span>Maximum discount amount exceed...!</span>");
            return false;
        } else if (min_advance_val > min_advance) {
            $("#info-box").empty().addClass("info-box").html("<span>Minimum advance amount fail to reach...!</span>");
            return false;
        } else if (product_id == "" || product_id == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please select product...!</span>");
            return false;
        } else if (financer_id == "" || financer_id == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please select financer...!</span>");
            return false;
        } else if (booking_expire_date == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select financer...!</span>");
            return false;
        } else if (ijara_plan_id == "" || ijara_plan_id == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please choose an Ijara Plan...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>