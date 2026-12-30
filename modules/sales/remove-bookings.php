<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>REMOVE BOOKING:</h3>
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
            echo "<div class='alert-box alert'>Booking Not Found</div>";
        } else {

            $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memberRows as $memberRows) {

                if (empty($memberRows['member_product_id'])) {

                    if (isset($_POST['submit'])) {
                        try {

                            $deleteSql = $db->prepare("DELETE FROM members WHERE id=:member_id");
                            $deleteSql->execute(array(':member_id' => $_GET['id']));

                            //DELETE ALL PAYMENT RELATED TO THE BOOKING
                            $payQuery = "SELECT * FROM payment_master WHERE user=:member_id";
                            $paySql = $db->prepare($payQuery);
                            $paySql->execute(array(':member_id' => $_GET['id']));
                            $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($payRows as $payRows) {

                                $deletePayMSql = $db->prepare("DELETE FROM payment_master WHERE id=:payment_id");
                                $deletePayMSql->execute(array(':payment_id' => $payRows['id']));

                                $deletePaySql = $db->prepare("DELETE FROM payments WHERE payment_master_id=:payment_id");
                                $deletePaySql->execute(array(':payment_id' => $payRows['id']));

                                if (file_exists("{$destination}slip_upload/{$payRows['referencePath']}")) {
                                    unlink("{$destination}slip_upload/{$payRows['referencePath']}");
                                }
                            }

                            echo "<div class='alert-box success'>Customer booking removed successfully</div>";
                            echo "<script>window.history.go(-2);</script>";
                        } catch (PDOException $e) {
                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                        }
                    }
                } else {

                    if (isset($_POST['submit'])) {
                        try {

                            $deleteSql = $db->prepare("DELETE FROM members WHERE id=:member_id");
                            $deleteSql->execute(array(':member_id' => $_GET['id']));

                            $deleteSql = $db->prepare("DELETE FROM member_products WHERE member_id=:member_id AND product_id=:product_id");
                            $deleteSql->execute(array(':member_id' => $_GET['id'], ':product_id' => $memberRows['product_id']));

                            //RELEASE OLD PRODUCT AND OLD MEMBER STATUS CHANGE//
                            $oldProductQuery = "UPDATE products SET status=:status, booked=:booked, user=:member_id, booked_date=:booked_date WHERE id=:product_id";
                            $oldProductSql = $db->prepare($oldProductQuery);
                            $oldProductSql->execute(array(
                                ':status' => 'available',
                                ':booked' => 'no',
                                ':member_id' => NULL,
                                ':booked_date' => NULL,
                                ':product_id' => $memberRows['product_id']
                            ));

                            //DELETE ALL PAYMENT RELATED TO THE BOOKING
                            $payQuery = "SELECT * FROM payment_master WHERE user=:member_id";
                            $paySql = $db->prepare($payQuery);
                            $paySql->execute(array(':member_id' => $_GET['id']));
                            $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($payRows as $payRows) {

                                $deletePayMSql = $db->prepare("DELETE FROM payment_master WHERE id=:payment_id");
                                $deletePayMSql->execute(array(':payment_id' => $payRows['id']));

                                $deletePaySql = $db->prepare("DELETE FROM payments WHERE payment_master_id=:payment_id");
                                $deletePaySql->execute(array(':payment_id' => $payRows['id']));

                                if (file_exists("{$destination}slip_upload/{$payRows['referencePath']}")) {
                                    unlink("{$destination}slip_upload/{$payRows['referencePath']}");
                                }
                            }

                            echo "<div class='alert-box success'>Customer booking removed successfully</div>";
                            echo "<script>window.history.go(-2);</script>";
                        } catch (PDOException $e) {
                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                        }
                    }
                }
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

                <?php
                if (empty($memberRows['member_product_id'])) {
                ?>
                    <fieldset class="large-4 panel columns">
                        <legend>MODEL DETAILS</legend>
                        <span>Name : <b><?php echo $memberRows['model_name'] ?></b></span><br>
                        <span>Year : <b><?php echo $memberRows['model_year'] ?></b></span><br>
                        <span>Color : <b><?php echo $memberRows['model_color'] ?></b></span><br>
                        <span style="color:red;"><b>NO PRODUCT ASSIGNED YET</b></span><br>
                    </fieldset>
                <?php
                } else {
                ?>
                    <fieldset class="large-4 panel columns">
                        <legend>PRODUCT DETAILS</legend>
                        <span>Name : <b><?php echo $memberRows['model'] ?></b></span><br>
                        <span>Engine # : <b><?php echo $memberRows['engine_no'] ?></b></span><br>
                        <span>Frame # : <b><?php echo $memberRows['frame_no'] ?></b></span><br>
                        <span>Color : <b><?php echo $memberRows['color'] ?></b></span><br>
                    </fieldset>
                <?php
                }
                ?>

                <form method="post">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-12 panel columns">
                        <label for="">Are your sure you want to remove this booking ?</label>
                        <div class="alert-box info radius">Removed By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>,
                            certify that the above information is true and correct</div>
                        <button type="submit" name="submit" class="button highlight radius">Remove</button>
                    </div>
                </form>
    <?php
            }
        }
    }
    ?>
</div>