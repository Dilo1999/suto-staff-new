<?php
if (!defined('direct')) {
    die('Sorry');
}

?>
<div class="row">
    <h3>ASSIGN PRODUCT:</h3>
    <?php

    if (isset($_GET['id'])) {

        $memberQuery = "SELECT loc.name as locationName, mem.booked_date, mem.conditions, mem.type, mem.id_no, mem.fullname, mem.contact_no, mem.address, 
        modl.model_id, modl.model_name, modl.built_year, modl.color, 
        modlp.sale_price
        FROM members as mem
        LEFT JOIN models as modl on mem.model_id = modl.model_id
        LEFT JOIN model_prices as modlp on modl.model_id = modlp.model_id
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
            echo "<div class='alert-box alert'>Booking Not Found</div>";
        } else {

            $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memberRows as $memberRows) {

                if (isset($_POST['submit'])) {

                    $product_id = $_POST['product_id'];

                    try {

                        $assignQuery = "INSERT INTO member_products(member_id, product_id, created_date, created_by)                        
                        VALUES(:member_id, :product_id, :created_date, :created_by)";
                        $assignSql = $db->prepare($assignQuery);
                        $assignSql->execute(array(
                            ':member_id' => $_GET['id'],
                            ':product_id' => $product_id,
                            ':created_date' => date('Y-m-d H:i:s'),
                            ':created_by' => $_SESSION['staffname'],
                        ));

                        $proQuery = "UPDATE products SET status=:status, user=:member_id, booked=:booked, booked_date=:booked_date WHERE id=:product_id";
                        $proSql = $db->prepare($proQuery);
                        $proSql->execute(array(
                            ':status' => 'booked',
                            ':member_id' => $_GET['id'],
                            ':booked' => 'yes',
                            ':booked_date' => date('Y-m-d H:i:s'),
                            ':product_id' => $product_id,
                        ));

                        echo "<div class='alert-box succes'>Successfully product assigned to {$memberRows['fullname']}</div>";
                        echo "<script>window.history.go(-2);</script>";
                    } catch (PDOException $e) {
                        echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                    }
                }

    ?>
                <form name="myForm" action="" method="post" onsubmit="return validateForm();">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="rows">
                        <div class="large-12 panel columns">
                            <div class="large-4 columns">
                                <legend>SALE DETAILS</legend>
                                <span>Booked Date : <b><?php echo date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) ?></b></span><br>
                                <span>Location : <b><?php echo $memberRows['locationName'] ?></b></span><br>
                                <span>Type : <b><?php echo $memberRows['type'] ?></b></span><br>
                                <span>Condition : <b><?php echo $memberRows['conditions'] ?></b></span>
                            </div>
                            <div class="large-4 columns">
                                <legend>CUSTOMER DETAILS</legend>
                                <span>ID Card # : <b><?php echo $memberRows['id_no'] ?></b></span><br>
                                <span>Full Name : <b><?php echo $memberRows['fullname'] ?></b></span><br>
                                <span>Contact # : <b><?php echo $memberRows['contact_no'] ?></b></span><br>
                                <span>Addresss : <b><?php echo $memberRows['address'] ?></b></span>
                            </div>
                            <div class="large-4 columns">
                                <legend>MODEL DETAILS</legend>
                                <span>Model : <b><?php echo $memberRows['model_name'] ?></b></span><br>
                                <span>Year : <b><?php echo $memberRows['built_year'] ?></b></span><br>
                                <span>Color : <b><?php echo $memberRows['color'] ?></b></span><br>
                                <span>Price : <b><?php echo $memberRows['sale_price'] ?></b></span>
                            </div>
                        </div>
                    </div>

                    <div class="rows">
                        <div class="large-12 panel columns">

                            <label for="">Product:</label>
                            <select name="product_id" id="product_id">
                                <option value="" selected>--- Select Product ---</option>
                                <?php
                                $proQuery = "SELECT pro.*, loc.name as productLocation                                    
                                FROM products as pro                                    
                                LEFT JOIN locations as loc on pro.agent_id = loc.id                                    
                                WHERE pro.status  = 'available' AND pro.booked = 'no' AND pro.conditions = 'new' AND pro.model_id=:model_id AND pro.conditions=:conditions
                                ORDER BY pro.name, pro.color";

                                $proSql = $db->prepare($proQuery);
                                $proSql->execute(array(':model_id' => $memberRows['model_id'], ':conditions' => $memberRows['conditions']));
                                $proRows = $proSql->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($proRows as $proRows) {
                                    echo "<option value='{$proRows['id']}'>{$memberRows['model_id']} {$proRows['name']} | {$proRows['engine_no']} | {$proRows['frame_no']} | ({$proRows['productLocation']})</option>";
                                }
                                ?>
                            </select>

                        </div>
                    </div>

                    <div class="rows">
                        <div class="large-12 panel columns">
                            <label for="">Are your sure you want to assign this product ?</label>
                            <div class="alert-box info radius">Assigned By: <?php echo $_SESSION['staffname']; ?></div>
                            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                            <button type="submit" name="submit" class="button highlight radius">Assign</button>
                        </div>
                    </div>
                </form>
    <?php
            }
        }
    }
    ?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>

<script type="text/javascript">
    function validateForm() {
        var product_id = $("#product_id").val();

        if (product_id == "") {
            $("#info-box").empty().addClass("info-box").html("<span>PLEASE SELETCT PRODUCT...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>