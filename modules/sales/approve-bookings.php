<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">

    <?php
    if (isset($_GET['id'])) {
        $membersQuery = "SELECT loc.name as locationName, 
        mem.*,
        pro.name as model, pro.engine_no, pro.frame_no, pro.color, pro.registration_number,
        modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id        
        FROM members as mem        
        LEFT JOIN member_products as mempro on mem.id=mempro.member_id
        LEFT JOIN products as pro on mempro.product_id=pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN models as modl on mem.model_id = modl.model_id 
        WHERE mem.id=:member_id LIMIT 1";

        $membersSql = $db->prepare($membersQuery);
        $membersSql->execute(array(':member_id' => $_GET['id']));
        $membersCount = $membersSql->rowCount();

        if ($membersCount == 0) {
            echo "<div class='alert-box alert'>Booking Not Found</div>";
        } else {

            $membersRows = $membersSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($membersRows as $membersRows) {

                $sale_price = (float) $membersRows['sale_price'];
                $max_discount = (float) $membersRows['max_discount'];
                $special_discount = (float) $membersRows['special_discount'];
                $finalPrice = $sale_price - ($max_discount + $special_discount);

                if (isset($_POST['submit'])) {
                    try {

                        if ($membersRows['sale_type'] == 'fullcash') {
                            $bookingQuery = "UPDATE members SET status=:status WHERE id=:member_id";
                            $bookingSql = $db->prepare($bookingQuery);
                            $bookingSql->execute(array(
                                ':status' => 'approved',
                                ':member_id' => $_GET['id']
                            ));
                        } else {

                            $bookingQuery = "UPDATE members SET status=:status WHERE id=:member_id";
                            $bookingSql = $db->prepare($bookingQuery);
                            $bookingSql->execute(array(
                                ':status' => 'agreement_signed',
                                ':member_id' => $_GET['id']
                            ));
                        }

                        echo "<div class='alert-box succes'>Booking Approved Successfully</div>";
                        echo "<script>window.history.go(-2);</script>";
                    } catch (PDOException $e) {
                        echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                    }
                }
    ?>

                <h3>APPROVE BOOKING (CUS-<?php echo sprintf("%06d", $_GET['id']); ?>):</h3>

                <div class="rows ">
                    <fieldset class="large-4 panel columns">
                        <span>Booked Date : <b><?php echo date('Y-m-d H:i:s', strtotime($membersRows['booked_date'])); ?></b></span><br>
                        <span>Location : <b><?php echo $membersRows['locationName']; ?></b></span><br>
                        <span>Type : <b><?php echo $membersRows['type']; ?></b></span><br>
                        <span>Sub-Type : <b><?php echo $membersRows['sale_type']; ?></b></span><br>
                    </fieldset>
                    <fieldset class="large-4 panel columns">
                        <span>ID Card # : <b><?php echo $membersRows['id_no']; ?></b></span><br>
                        <span>Name : <b><?php echo $membersRows['fullname']; ?></b></span><br>
                        <span>Contact # : <b><?php echo $membersRows['contact_no']; ?></b></span><br>
                        <span>Address : <b><?php echo $membersRows['address']; ?></b></span><br>
                    </fieldset>
                    <?php
                    if (empty($payRows['member_product_id'])) {
                    ?>
                        <fieldset class="large-4 panel columns">
                            <span>Model : <b><?php echo $membersRows['model_name']; ?></b></span><br>
                            <span>Buit Year # : <b><?php echo $membersRows['model_year']; ?></b></span><br>
                            <span>Color : <b><?php echo $membersRows['model_color']; ?></b></span><br>
                            <span></span><br>
                        </fieldset>
                    <?php
                    } else {
                    ?>
                        <fieldset class="large-4 panel columns">
                            <span>Model : <b><?php echo $membersRows['model_name']; ?></b></span><br>
                            <span>Engine # : <b><?php echo $membersRows['engine_no']; ?></b></span><br>
                            <span>Frame # : <b><?php echo $membersRows['frame_no']; ?></b></span><br>
                            <span>Color : <b><?php echo $membersRows['color']; ?></b></span><br>
                        </fieldset>
                    <?php
                    }
                    ?>
                    <div class='large-3 columns label success'>
                        <h5>PRICE : <?php echo $sale_price; ?></h5>
                    </div>
                    <div class='large-3 columns label success'>
                        <h5>MAX DISCOUNT : <?php echo $max_discount; ?></h5>
                    </div>
                    <div class='large-3 columns label success'>
                        <h5>SPECIAL DISCOUNT : <?php echo $special_discount; ?></h5>
                    </div>
                    <div class='large-3 columns label success'>
                        <h5>FINAL PRICE : <?php echo $finalPrice; ?></h5>
                    </div>
                </div>
                <hr>

                <form name="myForm" action="" method="post">

                    <div class="rows">
                        <div class="large-12 panel columns">
                            <label for="">Are your sure you want to approve this booking ?</label>
                            <div class="alert-box info radius">Approved By: <?php echo $_SESSION['staffname']; ?></div>
                            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                            <button type="submit" name="submit" class="button highlight radius">Approve</button>
                        </div>
                    </div>
                </form>
    <?php
            }
        }
    }
    ?>
</div>