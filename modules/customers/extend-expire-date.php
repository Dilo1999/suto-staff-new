<?php
if (!defined('direct')) {
    die('Sorry');
}
?>

<div class="row">
    <?php

    if (isset($_GET['id'])) {

        $memQuery = "SELECT mem.*,         
        modl.model_name, modl.built_year as model_year, modl.color as model_color, 
        mempro.member_product_id, 
        loc.name as locationName, 
        staff.fullname as staffname, 
        cop.financer_name, 
        pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
        FROM members as mem
        LEFT JOIN models as modl on mem.model_id = modl.model_id
        LEFT JOIN member_products as mempro on mem.id = mempro.member_id
        LEFT JOIN products as pro on mempro.product_id = pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
        LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
        WHERE mem.id=:member_id AND mem.type='corporate'";

        $memSql = $db->prepare($memQuery);
        $memSql->execute(array(':member_id' => $_GET['id']));
        $memberRowsCount = $memSql->rowCount();
        if ($memberRowsCount == 0) {
            echo "<div class='alert-box alert'>Customer Not Found</div>";
        } else {

            if (isset($_POST['submit'])) {

                $product_id = $_POST['product_id'];
                $financer_id = $_POST['financer_id'];

                $status = $_POST['status'];
                $booked_date = strtotime($_POST['booked_date']);
                $booking_expire_date = strtotime($_POST['booking_expire_date']);
                $booking_expire_date = date('Y-m-d g:i a', $booking_expire_date);
                $expireDate = new DateTime($booking_expire_date);
                $nowDate = new DateTime();

                if ($status == 'expired' && $expireDate->format('y-m-d') > $nowDate->format('y-m-d')) {

                    $checkProQuery = "SELECT * FROM products WHERE id=:product_id AND status='available' LIMIT 1";
                    $checkProSql = $db->prepare($checkProQuery);
                    $checkProSql->execute(array(':product_id' => $product_id));
                    $checkProCount = $checkProSql->rowCount();

                    if ($checkProCount > 0) {

                        $proQuery = "UPDATE products SET status=:status, booked=:booked, booked_date=:booked_date, user=:member_id WHERE id=:product_id";
                        $proSql = $db->prepare($proQuery);
                        $proSql->execute(array(
                            ':status' => 'booked',
                            ':booked' => 'yes',
                            ':member_id' => $_GET['id'],
                            ':booked_date' => $booked_date,
                            ':product_id' => $product_id
                        ));

                        $checkMemProQuery = "SELECT * FROM member_products WHERE product_id=:product_id AND member_id=:member_id LIMIT 1";
                        $checkMemProSql = $db->prepare($checkMemProQuery);
                        $checkMemProSql->execute(array(':product_id' => $product_id, ':member_id' => $_GET['id']));
                        $checkMemProCount = $checkMemProSql->rowCount();


                        if ($checkMemProCount == 0) {
                            $insertMemProQuery = "INSERT INTO member_products(member_id, product_id, created_date, created_by) VALUES (:member_id, :product_id, :created_date, :created_by)";
                            $insertMemProQuery = $db->prepare($insertMemProQuery);
                            $insertMemProQuery->execute(array(
                                ':member_id' => $_GET['id'],
                                ':product_id' => $product_id,
                                ':created_date' => date("Y-m-d H:i:s"),
                                ':created_by' => $_SESSION['staffname']
                            ));
                        }

                        $updateQuery = "UPDATE members SET status=:status, booking_expire_date=:booking_expire_date, financer_id=:financer_id WHERE id=:member_id LIMIT 1";
                        $updateSql = $db->prepare($updateQuery);
                        $updateSql->execute(array(
                            ':status' => $status == 'expired' ? 'pending' : $status,
                            ':booking_expire_date' => $booking_expire_date,
                            ':financer_id' => $financer_id,
                            ':member_id' => $_GET['id']
                        ));
                    } else {
                        echo "<div class='alert-box alert'>Sorry!... The product is not available now, Cannot extend the booking...</div>";
                    }
                } else {

                    $updateQuery = "UPDATE members SET status=:status, booking_expire_date=:booking_expire_date, financer_id=:financer_id WHERE id=:member_id LIMIT 1";
                    $updateSql = $db->prepare($updateQuery);
                    $updateSql->execute(array(
                        ':status' => $status,
                        ':booking_expire_date' => $booking_expire_date,
                        ':financer_id' => $financer_id,
                        ':member_id' => $_GET['id']
                    ));


                    echo "<div class='alert-box success'>Booking extended successfully</div>";
                    echo "<script>window.history.go(-2);</script>";
                }
            }

            $memberRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memberRows as $memberRows) {
    ?>

                <h3 style="text-transform: capitalize;">Extend Booking [ CUS-<?php echo sprintf("%06d", $_GET['id']); ?> ][ <?php echo "{$memberRows['type']}-{$memberRows['sale_type']}"; ?> ][ <?php echo "{$memberRows['status']}"; ?> ]</h3>

                <form action="" method="post" onsubmit="return validateForm();">
                    <input type="hidden" name="type" id="type" value="<?php echo $memberRows['type']; ?>">
                    <input type="hidden" name="sale_type" id="sale_type" value="<?php echo $memberRows['sale_type']; ?>">
                    <input type="hidden" name="status" id="status" value="<?php echo $memberRows['status']; ?>">
                    <input type="hidden" name="product_id" id="product_id" value="<?php echo $memberRows['product_id']; ?>">
                    <div class='large-12 columns' id="info-box"></div>

                    <fieldset class="large-12 panel columns">
                        <legend>BOOKING DETAILS</legend>
                        <spn>Booked Date : <?php echo $memberRows['booked_date']; ?></spn><br>
                        <spn>Expire Date : <?php echo $memberRows['booking_expire_date']; ?></spn><br>
                        <spn>Type : <?php echo $memberRows['type']; ?></spn><br>
                        <spn>Sub-Type : <?php echo $memberRows['sale_type']; ?></spn><br>
                        <spn>Booked By : <?php echo $memberRows['staffname']; ?></spn><br>
                    </fieldset>


                    <fieldset class="large-12 panel columns" style="color: blue;">
                        <legend style="text-transform: uppercase;">BOOKING INFO:</legend>

                        <div class="large-12 columns">
                            <label for="">Booked Date:</label>
                            <input type="text" name="booked_date" id="booked_date" value="<?php echo $memberRows['booked_date']; ?>">
                        </div>

                        <div class="large-12 columns">
                            <label for="">Financer:</label>
                            <select name="financer_id" id="financer_id">
                                <?php
                                $financerQuery = "SELECT * FROM financer WHERE status = '1' ORDER BY financer_name ASC";
                                $financerSql = $db->prepare($financerQuery);
                                $financerSql->execute();
                                $financerRows = $financerSql->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($financerRows as $financerRows) {
                                    if ($financerRows['financer_id'] == $memberRows['financer_id']) {
                                        echo "<option value='" . $financerRows['financer_id'] . "' selected>{$financerRows['financer_name']} | {$financerRows['hold_days']} Days</option>";
                                    } else {
                                        echo "<option value='" . $financerRows['financer_id'] . "'>{$financerRows['financer_name']} | {$financerRows['hold_days']} Days</option>";
                                    }
                                }
                                ?>
                            </select>
                            <br>
                        </div>

                        <div class="large-12 columns">
                            <label for="">Booking Expire Date:</label>
                            <input type="text" name="booking_expire_date" id="booking_expire_date" value="<?php echo $memberRows['booking_expire_date']; ?>">
                        </div>
                    </fieldset>

                    <div class="large-12 panel columns">
                        <div class="alert-box info radius">Extended By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"><?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                        <button type='submit' name='submit' class='button highlight radius'>Extend</button>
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
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>


<script type="text/javascript">
    $(document).ready(function() {

        $('*[name=booked_date]').handleDtpicker('hide');


        $('input[name="booking_expire_date"]').appendDtpicker({
            dateFormat: "YYYY-MM-DD",
            autodateOnStart: false,
            closeOnSelected: true,
            dateOnly: true,
        });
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
</script>