<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}

// Permission gate: only managers (supervisor), admins, and root can submit a refund request.
// Accounts (finance) does not initiate refunds — they process requests from others.
if (!preg_match('/root|admin|supervisor/', $_SESSION['user_level'])) {
    echo "<div class='alert-box alert'>You do not have permission to request a refund. Please contact your supervisor.</div>";
    return;
}
?>
<div class="row">
    <h3>REQUEST REFUND:</h3>
    <?php
    if (isset($_GET['id'])) {
        $memberQuery = "SELECT mem.*,
        modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id,
        loc.name as location,
        staff.fullname as staffName,
        pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model
        FROM members as mem
        LEFT JOIN models as modl on mem.model_id = modl.model_id
        LEFT JOIN member_products as mempro on mem.id = mempro.member_id
        LEFT JOIN products as pro on mempro.product_id = pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
        WHERE mem.id=:member_id
        LIMIT 1";

        $memberSql = $db->prepare($memberQuery);
        $memberSql->execute(array(':member_id' => $_GET['id']));
        $memberCount = $memberSql->rowCount();

        if ($memberCount == 0) {
            echo "<div class='alert-box alert'>Booking Not Found</div>";
            return;
        }

        $memberRows = $memberSql->fetch(PDO::FETCH_ASSOC);

        // Block if already fully refunded.
        if ($memberRows['status'] == 'refunded') {
            echo "<div class='alert-box alert'>This booking is already fully refunded. Nothing to request.</div>";
            return;
        }

        // Compute remaining paid (net of any prior refunds).
        $paidTotal = 0;
        $paySql = $db->prepare("SELECT COALESCE(SUM(amount), 0) as paid FROM payments WHERE user=:member_id");
        $paySql->execute(array(':member_id' => $_GET['id']));
        $paidTotal = (float) $paySql->fetchColumn();

        if ($paidTotal <= 0) {
            echo "<div class='alert-box alert'>No payments on this booking — there is nothing to refund.</div>";
            return;
        }

        // Block if a pending request already exists for this booking — accounts must resolve it first.
        $pendingSql = $db->prepare("SELECT id, requested_amount, refund_type, requested_date FROM refund_requests WHERE member_id=:member_id AND status='pending' LIMIT 1");
        $pendingSql->execute(array(':member_id' => $_GET['id']));
        $pendingRow = $pendingSql->fetch(PDO::FETCH_ASSOC);

        if ($pendingRow && !isset($_POST['submit'])) {
            echo "<div class='alert-box warning'>A pending refund request already exists for this booking:<br>
                <b>Request #" . $pendingRow['id'] . "</b> — " . number_format($pendingRow['requested_amount'], 2) . " (" . htmlspecialchars($pendingRow['refund_type']) . ") submitted on " . $pendingRow['requested_date'] . ".<br>
                Wait for the accounts team to process or reject it before submitting another.</div>";
            return;
        }

        if (isset($_POST['submit'])) {

            // Re-check for pending (race-safe).
            if ($pendingRow) {
                echo "<div class='alert-box alert'>A pending refund request already exists for this booking (#" . $pendingRow['id'] . "). Cannot submit another.</div>";
                return;
            }

            $requested_amount = (float) $_POST['requested_amount'];
            $refund_type = (isset($_POST['refund_type']) && $_POST['refund_type'] === 'partial') ? 'partial' : 'full';
            $request_reason = trim($_POST['request_reason']);

            if ($requested_amount <= 0) {
                echo "<div class='large-12 columns info-box'><span>Refund amount must be greater than zero.</span></div>";
            } elseif ($requested_amount > $paidTotal) {
                echo "<div class='large-12 columns info-box'><span>Refund amount cannot exceed the remaining paid (" . number_format($paidTotal, 2) . ").</span></div>";
            } elseif ($refund_type === 'full' && abs($requested_amount - $paidTotal) > 0.01) {
                echo "<div class='large-12 columns info-box'><span>A Full refund must equal the remaining paid total (" . number_format($paidTotal, 2) . "). Use Partial Refund for any smaller amount.</span></div>";
            } elseif ($request_reason === '') {
                echo "<div class='large-12 columns info-box'><span>Please provide a reason for the refund request.</span></div>";
            } else {
                try {
                    $db->beginTransaction();

                    $insertSql = $db->prepare("INSERT INTO refund_requests
                        (member_id, refund_type, requested_amount, request_reason, requested_by, requested_date, status)
                        VALUES (:member_id, :refund_type, :requested_amount, :request_reason, :requested_by, :requested_date, 'pending')");
                    $insertSql->execute(array(
                        ':member_id' => $_GET['id'],
                        ':refund_type' => $refund_type,
                        ':requested_amount' => $requested_amount,
                        ':request_reason' => $request_reason,
                        ':requested_by' => $_SESSION['staff_id'],
                        ':requested_date' => date('Y-m-d H:i:s'),
                    ));
                    $request_id = $db->lastInsertId();

                    // Booking timeline remark.
                    $remarkText = ucfirst($refund_type) . ' refund request #' . $request_id
                        . ' for ' . number_format($requested_amount, 2)
                        . ' submitted by ' . $_SESSION['staffname']
                        . ' on ' . date('Y-m-d')
                        . '. Awaiting accounts. Reason: ' . $request_reason;

                    $remarkSql = $db->prepare("INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)");
                    $remarkSql->execute(array(
                        ':remarks' => $remarkText,
                        ':created_date' => date('Y-m-d H:i:s'),
                        ':created_by' => $_SESSION['staffname'],
                        ':member_id' => $_GET['id'],
                    ));

                    $db->commit();

                    echo "<div class='alert-box success'>Refund request #" . $request_id . " submitted. The accounts team will review and process it.</div>";
                    echo "<script>setTimeout(function(){ window.history.go(-2); }, 1500);</script>";
                    return;
                } catch (PDOException $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    echo "<div class='large-12 columns info-box'><span>Request failed: " . htmlspecialchars($e->getMessage()) . "</span></div>";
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
            <span style="color:blue;">Remaining Paid : <b><?php echo number_format($paidTotal, 2); ?></b></span><br>
        </fieldset>
        <fieldset class="large-4 panel columns">
            <legend>CUSTOMER DETAILS</legend>
            <span>Name : <b><?php echo $memberRows['fullname'] ?></b></span><br>
            <span>ID Card # : <b><?php echo $memberRows['id_no'] ?></b></span><br>
            <span>Contact # : <b><?php echo $memberRows['contact_no'] ?></b></span><br>
            <span>Address : <b><?php echo $memberRows['address'] ?></b></span><br>
        </fieldset>
        <fieldset class="large-4 panel columns">
            <legend>PRODUCT / MODEL</legend>
            <?php if (!empty($memberRows['member_product_id'])) { ?>
                <span>Name : <b><?php echo $memberRows['model'] ?></b></span><br>
                <span>Engine # : <b><?php echo $memberRows['engine_no'] ?></b></span><br>
                <span>Frame # : <b><?php echo $memberRows['frame_no'] ?></b></span><br>
                <span>Color : <b><?php echo $memberRows['color'] ?></b></span><br>
            <?php } else { ?>
                <span>Model : <b><?php echo $memberRows['model_name'] ?></b></span><br>
                <span style="color:red;"><b>NO PRODUCT ASSIGNED</b></span><br>
            <?php } ?>
        </fieldset>

        <form action="" method="post" onsubmit="return validateForm();">
            <div class='large-12 columns' id="info-box"></div>
            <input type="hidden" id="paidTotal" value="<?php echo $paidTotal; ?>">

            <div class="large-12 panel columns">
                <fieldset style="color: blue">

                    <div class="large-12 columns">
                        <label><b>Refund Type:</b></label>
                        <label style="font-weight: normal; display: inline-block; margin-right: 18px;">
                            <input type="radio" name="refund_type" value="partial" id="rt_partial" checked> Partial Refund
                            <span style="color:#888; font-size:11px;">(booking & bike stay with the customer)</span>
                        </label>
                        <label style="font-weight: normal; display: inline-block;">
                            <input type="radio" name="refund_type" value="full" id="rt_full"> Full Refund
                            <span style="color:#888; font-size:11px;">(closes the booking, releases the bike)</span>
                        </label>
                        <hr>
                    </div>

                    <div class="large-12 columns">
                        <label for="requested_amount">Refund Amount: <b>(Remaining paid : <?php echo number_format($paidTotal, 2); ?>)</b></label>
                        <input type="text" name="requested_amount" id="requested_amount" value="">
                    </div>

                    <div class="large-12 columns">
                        <label for="request_reason"><b>Reason for Refund: <span style="color:red">*</span></b></label>
                        <textarea name="request_reason" id="request_reason" rows="4" cols="50" placeholder="Why is the customer requesting this refund?"></textarea>
                    </div>

                    <div class="large-12 columns">
                        <div class="alert-box info radius">Requested By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert">
                            <b>Note:</b> Submitting this only creates a request for the accounts team to review.<br>
                            No payment is recorded and the booking/bike stay unchanged until accounts processes it.
                        </div>
                        <button name="submit" id="submit" class="success button">Submit Refund Request</button>
                    </div>
                </fieldset>
            </div>
        </form>
    <?php
    }
    ?>
</div>

<script type="text/javascript">
    function validateForm() {
        var amount = Number($("#requested_amount").val());
        var paidTotal = Number($("#paidTotal").val());
        var refundType = $("input[name='refund_type']:checked").val();
        var reason = $.trim($("#request_reason").val());

        if (!amount || amount <= 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter the refund amount.</span>");
            return false;
        }
        if (amount > paidTotal) {
            $("#info-box").empty().addClass("info-box").html("<span>Refund amount cannot exceed remaining paid (" + paidTotal + ").</span>");
            return false;
        }
        if (refundType === 'full' && Math.abs(amount - paidTotal) > 0.01) {
            $("#info-box").empty().addClass("info-box").html("<span>Full refund must equal the remaining paid total. Switch to Partial Refund for a smaller amount.</span>");
            return false;
        }
        if (reason === "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please provide a reason for the refund request.</span>");
            return false;
        }
        return true;
    }

    // When user switches to Full, pre-fill the amount with remaining paid.
    $("input[name='refund_type']").on('change', function() {
        var paidTotal = Number($("#paidTotal").val());
        if (this.value === 'full') {
            $("#requested_amount").val(paidTotal);
        } else {
            $("#requested_amount").val('');
        }
    });
</script>
