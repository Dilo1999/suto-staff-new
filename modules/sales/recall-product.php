<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}

// Permission gate: only root and admin can recall a product from a customer.
// This is a server-side check — do not rely on hiding the menu button alone.
if (!preg_match('/root|admin/', $_SESSION['user_level'])) {
    echo "<div class='alert-box alert'>You do not have permission to recall a product. Only Admin and Root users can perform this action.</div>";
    return;
}
?>
<div class="row">
    <h3>RECALL PRODUCT FROM CUSTOMER:</h3>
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
                    echo "<div class='alert-box alert'>No product is currently assigned to this booking — nothing to recall.</div>";
                    return;
                }

                if ($memberRows['status'] == 'awaiting_refund' || $memberRows['status'] == 'refunded') {
                    echo "<div class='alert-box alert'>This booking is already in <b>" . htmlspecialchars($memberRows['status']) . "</b> state. The product has already been recalled.</div>";
                    return;
                }

                if ($memberRows['status'] == 'sold') {
                    echo "<div class='alert-box alert'>This bike has already been delivered to the customer (status: sold). It cannot be recalled from here.</div>";
                    return;
                }

                if (isset($_POST['submit'])) {
                    $release_reason = trim($_POST['release_reason']);

                    if (empty($release_reason)) {
                        echo "<div class='alert-box alert'>Please provide a reason for the recall.</div>";
                    } else {
                        try {
                            $db->beginTransaction();

                            // 1) Drop the customer ↔ product link.
                            $delLinkSql = $db->prepare("DELETE FROM member_products WHERE member_id=:member_id AND product_id=:product_id");
                            $delLinkSql->execute(array(
                                ':member_id' => $_GET['id'],
                                ':product_id' => $memberRows['product_id']
                            ));

                            // 2) Return the bike to stock so it can be re-assigned.
                            $proSql = $db->prepare("UPDATE products SET status=:status, booked=:booked, user=:user, booked_date=:booked_date WHERE id=:product_id");
                            $proSql->execute(array(
                                ':status' => 'available',
                                ':booked' => 'no',
                                ':user' => NULL,
                                ':booked_date' => NULL,
                                ':product_id' => $memberRows['product_id']
                            ));

                            // 3) Mark the booking as awaiting refund + write audit fields.
                            $memSql = $db->prepare("UPDATE members SET status=:status, released_for_refund_by=:by, released_for_refund_date=:dt, release_reason=:reason WHERE id=:member_id LIMIT 1");
                            $memSql->execute(array(
                                ':status' => 'awaiting_refund',
                                ':by' => $_SESSION['staff_id'],
                                ':dt' => date('Y-m-d H:i:s'),
                                ':reason' => $release_reason,
                                ':member_id' => $_GET['id']
                            ));

                            // 4) Auto-remark for the booking timeline.
                            $remarkSql = $db->prepare("INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)");
                            $remarkSql->execute(array(
                                ':remarks' => 'Product recalled by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . '. Reason: ' . $release_reason . '. Refund payment pending.',
                                ':created_date' => date('Y-m-d H:i:s'),
                                ':created_by' => $_SESSION['staffname'],
                                ':member_id' => $_GET['id']
                            ));

                            $db->commit();

                            echo "<div class='alert-box success'>Product recalled successfully. The bike is now available for re-assignment. The customer's refund must still be processed by the accounts team.</div>";
                            echo "<script>window.history.go(-2);</script>";
                            return;
                        } catch (PDOException $e) {
                            if ($db->inTransaction()) {
                                $db->rollBack();
                            }
                            echo "<div class='large-12 columns info-box'><span>Recall failed: " . htmlspecialchars($e->getMessage()) . "</span></div>";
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
                <fieldset class="large-4 panel columns">
                    <legend>PRODUCT BEING RECALLED</legend>
                    <span>Name : <b><?php echo $memberRows['model'] ?></b></span><br>
                    <span>Engine # : <b><?php echo $memberRows['engine_no'] ?></b></span><br>
                    <span>Frame # : <b><?php echo $memberRows['frame_no'] ?></b></span><br>
                    <span>Color : <b><?php echo $memberRows['color'] ?></b></span><br>
                </fieldset>

                <form action="" method="post" onsubmit="return validateForm();">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-12 panel columns">
                        <fieldset>

                            <div class="large-12 columns">
                                <label for="release_reason"><b>Reason for Recall: <span style="color:red">*</span></b></label>
                                <textarea name="release_reason" id="release_reason" rows="4" cols="50" placeholder="Why is the product being recalled? (e.g., Customer requested refund — awaiting accounts processing)"></textarea>
                            </div>

                            <div class="large-12 columns">
                                <div class="alert-box info radius">Recalled By: <?php echo $_SESSION['staffname']; ?></div>
                                <div class="alert-box alert">
                                    <b>Note:</b> This will return the bike to stock and make it available for assignment to another customer.<br>
                                    The customer's refund payment must still be processed separately by the accounts team via the Refund button.<br>
                                    I, <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct.
                                </div>
                                <button name="submit" id="submit" class="alert button">Recall Product</button>
                            </div>
                        </fieldset>
                    </div>
                </form>
    <?php
            }
        }
    }
    ?>
</div>

<script type="text/javascript">
    function validateForm() {
        var reason = $.trim($("#release_reason").val());
        if (reason == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter a reason for recall...!</span>");
            return false;
        }
        return true;
    }
</script>
