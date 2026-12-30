<?php
if (!defined('direct')) {
    die('Sorry');
}

?>
<div class="row">
    <h3>REMOVE PRODUCT:</h3>
    <?php

    if (isset($_GET['id'])) {

        $memProQuery = "SELECT loc.name as locationName, 
        mem.id as member_id, mem.booked_date, mem.conditions, mem.type, mem.id_no, mem.fullname, mem.contact_no, mem.address, 
        modl.model_id, modl.model_name, modl.built_year, modl.color, 
        modlp.sale_price,
        mempro.member_product_id, 
        pro.id as product_id
        FROM members as mem
        LEFT JOIN models as modl on mem.model_id = modl.model_id
        LEFT JOIN model_prices as modlp on modl.model_id = modlp.model_id
        LEFT JOIN member_products as mempro on mem.id = mempro.member_id
        LEFT JOIN products as pro on mempro.product_id = pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
        LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
        WHERE mempro.member_product_id=:member_product_id
        LIMIT 1";

        $memProSql = $db->prepare($memProQuery);
        $memProSql->execute(array(':member_product_id' => $_GET['id']));
        $memProCount = $memProSql->rowCount();

        if ($memProCount == 0) {
            echo "<div class='alert-box alert'>Assign Product Not Found</div>";
        } else {

            $memProRows = $memProSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memProRows as $memProRows) {

                if (isset($_POST['submit'])) {

                    try {

                        $sql = $db->prepare("DELETE FROM member_products WHERE member_product_id=:member_product_id");
                        $sql->execute(array(':member_product_id' => $_GET['id']));

                        //RELEASE OLD PRODUCT AND OLD MEMBER STATUS CHANGE//
                        $oldProductQuery = "UPDATE products SET status=:status, booked=:booked, user=:member_id, booked_date=:booked_date WHERE id=:product_id";
                        $oldProductSql = $db->prepare($oldProductQuery);
                        $oldProductSql->execute(array(
                            ':status' => 'available',
                            ':booked' => 'no',
                            ':member_id' => NULL,
                            ':booked_date' => NULL,
                            ':product_id' => $memProRows['product_id']
                        ));
                        
                        //CHNAGE BOOKING STATUS TO BOOKED//
                        $oldMemberQuery = "UPDATE members SET status=:status WHERE id=:member_id";
                        $oldMemberSql = $db->prepare($oldMemberQuery);
                        $oldMemberSql->execute(array(
                            ':status' => 'booked',
                            ':member_id' => $memProRows['member_id']
                        ));

                        echo "<div class='alert-box succes'>Successfully product removed from {$memProRows['fullname']}</div>";
                        echo "<script>window.history.go(-2);</script>";
                        
                    } catch (PDOException $e) {
                        echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                    }
                }

    ?>
                <form method="post" onsubmit="return validateForm();">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="rows">
                        <div class="large-12 panel columns">
                            <div class="large-4 columns">
                                <legend>SALE DETAILS</legend>
                                <span>Booked Date : <b><?php echo date('Y-m-d H:i:s', strtotime($memProRows['booked_date'])) ?></b></span><br>
                                <span>Location : <b><?php echo $memProRows['locationName'] ?></b></span><br>
                                <span>Type : <b><?php echo $memProRows['type'] ?></b></span><br>
                                <span>Condition : <b><?php echo $memProRows['conditions'] ?></b></span>
                            </div>
                            <div class="large-4 columns">
                                <legend>CUSTOMER DETAILS</legend>
                                <span>ID Card # : <b><?php echo $memProRows['id_no'] ?></b></span><br>
                                <span>Full Name : <b><?php echo $memProRows['fullname'] ?></b></span><br>
                                <span>Contact # : <b><?php echo $memProRows['contact_no'] ?></b></span><br>
                                <span>Addresss : <b><?php echo $memProRows['address'] ?></b></span>
                            </div>
                            <div class="large-4 columns">
                                <legend>MODEL DETAILS</legend>
                                <span>Model : <b><?php echo $memProRows['model_name'] ?></b></span><br>
                                <span>Year : <b><?php echo $memProRows['built_year'] ?></b></span><br>
                                <span>Color : <b><?php echo $memProRows['color'] ?></b></span><br>
                                <span>Price : <b><?php echo $memProRows['sale_price'] ?></b></span>
                            </div>
                        </div>
                    </div>

                    <div class="rows">
                        <div class="large-12 panel columns">
                            <label for="">Are your sure you want to remove this product ?</label>
                            <div class="alert-box info radius">Removed By: <?php echo $_SESSION['staffname']; ?></div>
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