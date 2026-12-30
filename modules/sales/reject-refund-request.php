<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}

// Permission gate: only accounts (finance) and root can reject refund requests.
// Admins can see the queue (read-only) but cannot process or reject.
if (!preg_match('/root|finance/', $_SESSION['user_level'])) {
    echo "<div class='alert-box alert'>You do not have permission to reject refund requests. Only Accounts (Finance) and Root can process the queue.</div>";
    return;
}
?>
<div class="row">
    <h3>REJECT REFUND REQUEST:</h3>
    <?php
    if (isset($_GET['id'])) {

        $reqSql = $db->prepare("SELECT r.*, mem.fullname, mem.id_no, mem.contact_no, reqStaff.fullname as requestedByName
                                FROM refund_requests r
                                JOIN members mem ON r.member_id = mem.id
                                LEFT JOIN sales_staff reqStaff ON r.requested_by = reqStaff.id
                                WHERE r.id=:req_id LIMIT 1");
        $reqSql->execute(array(':req_id' => $_GET['id']));
        $req = $reqSql->fetch(PDO::FETCH_ASSOC);

        if (!$req) {
            echo "<div class='alert-box alert'>Refund request not found.</div>";
            return;
        }

        if ($req['status'] !== 'pending') {
            echo "<div class='alert-box alert'>This request is already <b>" . htmlspecialchars($req['status']) . "</b> and cannot be rejected.</div>";
            return;
        }

        if (isset($_POST['submit'])) {
            $rejection_reason = trim($_POST['rejection_reason']);

            if ($rejection_reason === '') {
                echo "<div class='large-12 columns info-box'><span>Please provide a reason for rejection.</span></div>";
            } else {
                try {
                    $db->beginTransaction();

                    $updateSql = $db->prepare("UPDATE refund_requests
                                               SET status='rejected', processed_by=:processed_by, processed_date=:processed_date, rejection_reason=:rejection_reason
                                               WHERE id=:req_id AND status='pending' LIMIT 1");
                    $updateSql->execute(array(
                        ':processed_by' => $_SESSION['staff_id'],
                        ':processed_date' => date('Y-m-d H:i:s'),
                        ':rejection_reason' => $rejection_reason,
                        ':req_id' => $_GET['id'],
                    ));

                    $remarkText = 'Refund request #' . $_GET['id']
                        . ' (' . number_format($req['requested_amount'], 2) . ', ' . $req['refund_type'] . ')'
                        . ' rejected by ' . $_SESSION['staffname']
                        . ' on ' . date('Y-m-d')
                        . '. Reason: ' . $rejection_reason;

                    $remarkSql = $db->prepare("INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)");
                    $remarkSql->execute(array(
                        ':remarks' => $remarkText,
                        ':created_date' => date('Y-m-d H:i:s'),
                        ':created_by' => $_SESSION['staffname'],
                        ':member_id' => $req['member_id'],
                    ));

                    $db->commit();

                    echo "<div class='alert-box success'>Refund request #" . $_GET['id'] . " rejected.</div>";
                    echo "<script>setTimeout(function(){ window.location.href = '" . $siteurl . "refund-requests'; }, 1500);</script>";
                    return;
                } catch (PDOException $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    echo "<div class='large-12 columns info-box'><span>Reject failed: " . htmlspecialchars($e->getMessage()) . "</span></div>";
                }
            }
        }
    ?>
        <fieldset class="large-12 panel columns">
            <legend>REFUND REQUEST #<?php echo $req['id']; ?></legend>
            <span>Customer : <b><?php echo htmlspecialchars($req['fullname']); ?></b> (<?php echo htmlspecialchars($req['id_no']); ?>)</span><br>
            <span>Contact : <b><?php echo htmlspecialchars($req['contact_no']); ?></b></span><br>
            <span>Amount : <b><?php echo number_format($req['requested_amount'], 2); ?></b> (<?php echo htmlspecialchars($req['refund_type']); ?>)</span><br>
            <span>Requested By : <b><?php echo htmlspecialchars($req['requestedByName']); ?></b> on <?php echo $req['requested_date']; ?></span><br>
            <span>Reason : <b><?php echo htmlspecialchars($req['request_reason']); ?></b></span><br>
        </fieldset>

        <form action="" method="post" onsubmit="return validateForm();">
            <div class='large-12 columns' id="info-box"></div>
            <div class="large-12 panel columns">
                <fieldset>
                    <div class="large-12 columns">
                        <label for="rejection_reason"><b>Rejection Reason: <span style="color:red">*</span></b></label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="4" cols="50" placeholder="Why is this request being rejected? (e.g., customer reconciled and decided to keep the booking)"></textarea>
                    </div>

                    <div class="large-12 columns">
                        <div class="alert-box info radius">Rejected By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert">
                            <b>Note:</b> No payment will be recorded. The requesting manager will see this on the booking timeline.
                        </div>
                        <button name="submit" id="submit" class="alert button">Reject Request</button>
                        <a class="button" href="<?php echo $siteurl; ?>refund-requests" style="background:#888;">Cancel</a>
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
        var reason = $.trim($("#rejection_reason").val());
        if (reason === "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please provide a rejection reason.</span>");
            return false;
        }
        return true;
    }
</script>
