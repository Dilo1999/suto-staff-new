<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}

// Permission gate: only root and finance (accounts) can disburse refunds.
// Admins can request a refund but cannot disburse it (must go via accounts).
// Server-side check — do not rely on hiding the menu button alone.
if (!preg_match('/root|finance/', $_SESSION['user_level'])) {
    echo "<div class='alert-box alert'>You do not have permission to process refunds. Only Root and Accounts (Finance) users can disburse refunds. If you need a refund, use the Request Refund button instead.</div>";
    return;
}

// Auto-link: if launched directly on a booking that has a pending refund request,
// redirect into the request-processing flow so the two paths converge.
if (isset($_GET['id']) && !isset($_GET['req_id'])) {
    $autoLinkSql = $db->prepare("SELECT id FROM refund_requests WHERE member_id=:member_id AND status='pending' ORDER BY requested_date DESC LIMIT 1");
    $autoLinkSql->execute(array(':member_id' => $_GET['id']));
    $autoLinkReqId = $autoLinkSql->fetchColumn();
    if ($autoLinkReqId) {
        echo "<div class='alert-box info'>A pending refund request (#" . $autoLinkReqId . ") exists for this booking — opening it for processing...</div>";
        echo "<script>window.location.replace('" . $siteurl . "refund-bookings/" . $_GET['id'] . "?req_id=" . $autoLinkReqId . "');</script>";
        return;
    }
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

                $paidTotal = 0;
                $oldPaymentQuery = "SELECT * FROM payments WHERE user=:member_id";
                $oldPaymentSql = $db->prepare($oldPaymentQuery);
                $oldPaymentSql->execute(array(':member_id' => $_GET['id']));
                $oldPaymentRows = $oldPaymentSql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($oldPaymentRows as $oldPaymentRows) {
                    $paidTotal += (float)$oldPaymentRows['amount'];
                }

                // If launched from the refund-requests queue, load the request so we can
                // lock the amount/type fields and mark it approved on submit.
                $refundRequest = null;
                if (isset($_GET['req_id'])) {
                    $reqSql = $db->prepare("SELECT r.*, reqStaff.fullname as requestedByName
                                            FROM refund_requests r
                                            LEFT JOIN sales_staff reqStaff ON r.requested_by = reqStaff.id
                                            WHERE r.id=:req_id AND r.member_id=:member_id LIMIT 1");
                    $reqSql->execute(array(
                        ':req_id' => $_GET['req_id'],
                        ':member_id' => $_GET['id'],
                    ));
                    $refundRequest = $reqSql->fetch(PDO::FETCH_ASSOC);

                    if (!$refundRequest) {
                        echo "<div class='alert-box alert'>Refund request not found for this booking.</div>";
                        return;
                    }
                    if ($refundRequest['status'] !== 'pending') {
                        echo "<div class='alert-box alert'>Refund request #" . $refundRequest['id'] . " is already <b>" . htmlspecialchars($refundRequest['status']) . "</b> and cannot be processed again.</div>";
                        return;
                    }

                    echo "<div class='alert-box info'><b>Processing Refund Request #" . $refundRequest['id'] . "</b><br>
                        Submitted by " . htmlspecialchars($refundRequest['requestedByName']) . " on " . $refundRequest['requested_date'] . ".<br>
                        Reason: " . htmlspecialchars($refundRequest['request_reason']) . "</div>";
                }

                if (isset($_POST['submit'])) {

                    $refundAmount = (float) ($_POST['refundAmount']);
                    $refundRemarks = ($_POST['refundRemarks']);

                    // Refund type: 'partial' keeps booking + product as-is; 'full' (default) closes & releases.
                    $refund_type = (isset($_POST['refund_type']) && $_POST['refund_type'] === 'partial') ? 'partial' : 'full';

                    // If processing an approved request, server-side override prevents
                    // tampering with the locked amount/type fields in the form.
                    if ($refundRequest) {
                        $refundAmount = (float) $refundRequest['requested_amount'];
                        $refund_type = $refundRequest['refund_type'];
                    }

                    $method = ($_POST['method']);

                    $referenceDateCheque = ($_POST['referenceDateCheque']);
                    $referenceNumberCheque = ($_POST['referenceNumberCheque']);

                    $referenceDateTransfer = ($_POST['referenceDateTransfer']);
                    $referenceNumberTransfer = ($_POST['referenceNumberTransfer']);

                    $referenceDate = NULL;
                    $referenceNumber = NULL;
                    $referencePath = null;
                    $isSlipUploaded = 'no';

                    if ($method == 'cheque') {
                        $referenceDate = $referenceDateCheque;
                        $referenceNumber = $referenceNumberCheque;
                    }
                    if ($method == 'banktransfer') {
                        $referenceDate = $referenceDateTransfer;
                        $referenceNumber = $referenceNumberTransfer;

                        $info = pathinfo($_FILES['referencePathTransfer']['name']);
                        $ext = $info['extension']; // get the extension of the file
                        $newname = "{$referenceNumber}.{$ext}";
                        if (move_uploaded_file($_FILES['referencePathTransfer']['tmp_name'], "{$destination}slip_upload/{$newname}")) {
                            $referencePath = "{$destination}slip_upload/{$newname}";
                            $isSlipUploaded = 'yes';
                        }
                    }

                    $master_type = 'normal';

                    $checkRefQuery = "SELECT * FROM payment_master WHERE referenceNumber=:referenceNumber LIMIT 1";
                    $checkRefSql = $db->prepare($checkRefQuery);
                    $checkRefSql->execute(array(':referenceNumber' => $referenceNumber));
                    $checkRefCount = $checkRefSql->rowCount();

                    // Server-side amount + type checks. $paidTotal was just computed above from the DB,
                    // so it already nets any prior partial refunds (which are stored as negative payments).
                    if ($refundAmount <= 0) {
                        echo "<div class='large-12 columns info-box'><span>Refund amount must be greater than zero.</span></div>";
                    } elseif ($refundAmount > $paidTotal) {
                        echo "<div class='large-12 columns info-box'><span>Refund amount cannot exceed the remaining paid (" . number_format($paidTotal, 2) . ").</span></div>";
                    } elseif ($refund_type === 'full' && abs($refundAmount - $paidTotal) > 0.01) {
                        echo "<div class='large-12 columns info-box'><span>A Full refund must equal the remaining paid total (" . number_format($paidTotal, 2) . "). Use Partial Refund for any smaller amount.</span></div>";
                    } elseif ($checkRefCount > 0) {
                        echo "<div class='large-12 columns info-box'>
                        <span>{$referenceNumber} reference number already exist in system...!</span>
                        </div>";
                    } else {

                        try {
                            $db->beginTransaction();

                            //Payment Master Table
                            $sql = "INSERT into payment_master(user, referenceDate, referenceNumber, referencePath, isSlipUploaded, agent_id, taken_by, type, method, payment_date, amount, remarks, balance, refund_type)
                            VALUES(:user, :referenceDate, :referenceNumber, :referencePath, :isSlipUploaded, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :remarks, :balance, :refund_type)";

                            $q = $db->prepare($sql);
                            $q->execute(array(
                                ':user' => $_GET['id'],
                                ':referenceDate' => $referenceDate,
                                ':referenceNumber' => $referenceNumber,
                                ':referencePath' => $referencePath,
                                ':isSlipUploaded' => $isSlipUploaded,
                                ':type' => $master_type,
                                ':method' => $method,
                                ':payment_date' => date("Y-m-d H:i:s"),
                                ':amount' => $refundAmount * -1,
                                ':remarks' => $refundRemarks,
                                ':balance' => 0,
                                ':taken_by' => $_SESSION['staff_id'],
                                ':agent_id' => $_SESSION['agent_id'],
                                ':refund_type' => $refund_type,
                            ));
                            $refund_master_id = $db->lastInsertId();


                            $refundPayQuery = "INSERT into payments (referenceDate, referenceNumber, user, method, payment_date, amount, taken_by, agent_id, max_discount, type, payment_master_id, remarks, balance)
                            VALUES(:referenceDate, :referenceNumber, :user, :method, :payment_date, :amount, :taken_by, :agent_id, :max_discount, :type, :payment_master_id, :remarks, :balance)";

                            $refundPaySql = $db->prepare($refundPayQuery);
                            $refundPaySql->execute(array(
                                ':referenceDate' => $referenceDate,
                                ':referenceNumber' => $referenceNumber,
                                ':user' => $_GET['id'],
                                ':method' =>  $method,
                                ':payment_date' => date("Y-m-d H:i:s"),
                                ':amount' => $refundAmount * -1,
                                ':taken_by' => $_SESSION['staff_id'],
                                ':agent_id' => $_SESSION['agent_id'],
                                ':max_discount' => 0,
                                ':type' => 'refund',
                                ':payment_master_id' => $refund_master_id,
                                ':remarks' => $refundRemarks,
                                ':balance' => 0,
                            ));

                            // Prepare a single remarks insert for reuse below.
                            $remarksQuery = "INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)";
                            $remarksSql = $db->prepare($remarksQuery);

                            $memberSql = $db->prepare("UPDATE members SET status=:status WHERE id=:user LIMIT 1");

                            // Decide if this refund closes the booking. Full always closes.
                            // Partial closes only when it brings cumulative remaining-paid to zero.
                            $remaining = $paidTotal - $refundAmount;
                            $closesBooking = ($refund_type === 'full') || ($remaining <= 0.01);

                            if ($refund_type === 'full') {
                                // Full refund: legacy behaviour, status -> refunded, single remark.
                                $memberSql->execute(array(
                                    ':status' => 'refunded',
                                    ':user' => $_GET['id']
                                ));

                                $remarksSql->execute(array(
                                    ':remarks' => 'Payment refunded by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . ' by ' . $method,
                                    ':created_date' => date("Y-m-d H:i:s"),
                                    ':created_by' => $_SESSION['staffname'],
                                    ':member_id' =>  $_GET['id']
                                ));
                            } else {
                                // Partial refund: do NOT change status, do NOT release product.
                                // Always write a per-refund timeline remark.
                                $partialRemark = 'Partial refund of ' . number_format($refundAmount, 2)
                                    . ' processed by ' . $_SESSION['staffname']
                                    . ' on ' . date('Y-m-d')
                                    . ' via ' . $method
                                    . '. Remaining paid: ' . number_format(max($remaining, 0), 2)
                                    . (trim($refundRemarks) !== '' ? '. Reason: ' . $refundRemarks : '');

                                $remarksSql->execute(array(
                                    ':remarks' => $partialRemark,
                                    ':created_date' => date("Y-m-d H:i:s"),
                                    ':created_by' => $_SESSION['staffname'],
                                    ':member_id' =>  $_GET['id']
                                ));

                                // Auto-close: cumulative refunds now equal the paid total. Close the
                                // booking and release the bike (if it is still linked).
                                if ($closesBooking) {
                                    $memberSql->execute(array(
                                        ':status' => 'refunded',
                                        ':user' => $_GET['id']
                                    ));
                                    $remarksSql->execute(array(
                                        ':remarks' => 'Cumulative refunds equal the paid total. Booking auto-closed and any remaining product released.',
                                        ':created_date' => date("Y-m-d H:i:s"),
                                        ':created_by' => $_SESSION['staffname'],
                                        ':member_id' =>  $_GET['id']
                                    ));
                                }
                            }

                            // Product release runs for Full refunds, and for Partial refunds that auto-closed the booking.
                            // If admin has already recalled the bike (status was 'awaiting_refund'),
                            // member_products row is gone and product is already 'available' — skip.
                            // Re-check the link directly to avoid race conditions with concurrent recalls.
                            if ($closesBooking) {
                                $checkLinkSql = $db->prepare("SELECT product_id FROM member_products WHERE member_id=:member_id LIMIT 1");
                                $checkLinkSql->execute(array(':member_id' => $_GET['id']));
                                $linkRow = $checkLinkSql->fetch(PDO::FETCH_ASSOC);

                                if ($linkRow && !empty($linkRow['product_id'])) {
                                    // Drop the link
                                    $delLinkSql = $db->prepare("DELETE FROM member_products WHERE member_id=:member_id AND product_id=:product_id");
                                    $delLinkSql->execute(array(
                                        ':member_id' => $_GET['id'],
                                        ':product_id' => $linkRow['product_id']
                                    ));

                                    //RELEASE OLD PRODUCT AND OLD MEMBER STATUS CHANGE//
                                    $oldProductQuery = "UPDATE products SET status=:status, booked=:booked, user=:user, booked_date=:booked_date WHERE id=:product_id";
                                    $oldProductSql = $db->prepare($oldProductQuery);
                                    $oldProductSql->execute(array(
                                        ':status' => 'available',
                                        ':booked' => 'no',
                                        ':user' => NULL,
                                        ':booked_date' => NULL,
                                        ':product_id' => $linkRow['product_id']
                                    ));
                                }
                            }

                            // If this refund came from a request, mark the request approved (atomically with the payment).
                            if ($refundRequest) {
                                $approveSql = $db->prepare("UPDATE refund_requests
                                                            SET status='approved', processed_by=:processed_by, processed_date=:processed_date, payment_master_id=:payment_master_id
                                                            WHERE id=:req_id AND status='pending' LIMIT 1");
                                $approveSql->execute(array(
                                    ':processed_by' => $_SESSION['staff_id'],
                                    ':processed_date' => date('Y-m-d H:i:s'),
                                    ':payment_master_id' => $refund_master_id,
                                    ':req_id' => $refundRequest['id'],
                                ));

                                $remarksSql->execute(array(
                                    ':remarks' => 'Refund request #' . $refundRequest['id'] . ' processed and disbursed by ' . $_SESSION['staffname'] . '.',
                                    ':created_date' => date('Y-m-d H:i:s'),
                                    ':created_by' => $_SESSION['staffname'],
                                    ':member_id' => $_GET['id'],
                                ));
                            }

                            $db->commit();

                            if ($refund_type === 'partial' && !$closesBooking) {
                                echo "<div class='alert-box success'>Partial refund of " . number_format($refundAmount, 2) . " recorded. Remaining paid: " . number_format($remaining, 2) . ". Booking and product unchanged.</div>";
                            } else {
                                echo "<div class='alert-box success'>Payment Refunded Successfully</div>";
                            }
                            // echo "<script>window.history.go(-2);</script>";
                        } catch (PDOException $e) {
                            if ($db->inTransaction()) {
                                $db->rollBack();
                            }
                            echo "<div class='large-12 columns info-box'><span>" . htmlspecialchars($e->getMessage()) . "</span></div>";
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

                <form action="" method="post" enctype="multipart/form-data" onsubmit="return validateForm();">

                    <input type="hidden" name="paidTotal" id="paidTotal" value="<?php echo $paidTotal; ?>">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-12 panel columns">
                        <fieldset style="color: blue">

                            <?php
                            // Lock the type + amount when processing an approved refund request.
                            $lockType = $refundRequest ? $refundRequest['refund_type'] : 'full';
                            $lockAmount = $refundRequest ? (float) $refundRequest['requested_amount'] : $paidTotal;
                            $isLocked = $refundRequest ? true : false;
                            ?>

                            <div class="large-12 columns">
                                <label><b>Refund Type:</b></label>
                                <label style="font-weight: normal; display: inline-block; margin-right: 18px;">
                                    <input type="radio" name="refund_type" value="full" id="rt_full" <?php echo $lockType === 'full' ? 'checked' : ''; ?> <?php echo $isLocked ? 'disabled' : ''; ?>> Full Refund
                                    <span style="color:#888; font-size:11px;">(closes the booking & releases the bike)</span>
                                </label>
                                <label style="font-weight: normal; display: inline-block;">
                                    <input type="radio" name="refund_type" value="partial" id="rt_partial" <?php echo $lockType === 'partial' ? 'checked' : ''; ?> <?php echo $isLocked ? 'disabled' : ''; ?>> Partial Refund
                                    <span style="color:#888; font-size:11px;">(records refund only; booking & bike unchanged)</span>
                                </label>
                                <?php if ($isLocked) { ?>
                                    <input type="hidden" name="refund_type" value="<?php echo htmlspecialchars($lockType); ?>">
                                    <p style="color:#a00; font-size:11px; margin-top:6px;">Type is locked — defined by refund request #<?php echo $refundRequest['id']; ?>.</p>
                                <?php } ?>
                                <hr>
                            </div>

                            <div class="large-12 columns">
                                <label for="">Refund Amount: <b>(Remaining paid : <?php echo number_format($paidTotal, 2); ?> )</b></label>
                                <input type="text" name="refundAmount" id="refundAmount" value="<?php echo $lockAmount; ?>" <?php echo $isLocked ? 'readonly style="background:#eee;"' : ''; ?>>
                                <?php if ($isLocked) { ?>
                                    <p style="color:#a00; font-size:11px; margin-top:6px;">Amount is locked — defined by refund request #<?php echo $refundRequest['id']; ?>.</p>
                                <?php } ?>
                                <span id="refund_type_hint" style="color:#888; font-size:11px;"></span>
                            </div>

                            <div class="large-12 columns">
                                <label for="">Method:</label>
                                <select name="method" id="method">
                                    <option value="" selected>--- Select Method ---</option>
                                    <option value="cash">Cash</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="banktransfer">Bank Transfer</option>
                                </select>
                                <hr>

                                <div id="chequeDiv" style="display:none;">
                                    <label for="">Cheque #:</label>
                                    <input type="text" name="referenceNumberCheque" id="referenceNumberCheque">
                                    <label for="">Cheque Date:</label>
                                    <input type="text" name="referenceDateCheque" id="referenceDateCheque">
                                    <hr>
                                    <span style="color:red;  font-size:x-small">Note: Plesae enter the correct cheque date, number and bank, that shows in cheque leaf...!</span>
                                </div>

                                <div id="banktransferDiv" style="display:none;">
                                    <label for="">BLAZ #:</label>
                                    <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer">
                                    <label for="">Slip Date:</label>
                                    <input type="text" name="referenceDateTransfer" id="referenceDateTransfer">
                                    <label for="">Slip:</label>
                                    <input type="file" accept="image/png, image/jpeg" class="form-control" name="referencePathTransfer" id="referencePathTransfer">
                                    <hr>
                                    <span style="color:red; font-size:x-small">Note: Plesae enter the correct slip date and BLAZ number, that shows in transfer slip...!</span>
                                </div>
                            </div>

                            <div class="large-12 columns">
                                <br>
                                <label for="">Remarks:</label>
                                <textarea name="refundRemarks" id="refundRemarks" rows="4" cols="50"></textarea>
                            </div>

                            <div class="large-12 columns">
                                <div class="alert-box info radius">Refund By: <?php echo $_SESSION['staffname']; ?></div>
                                <div class="alert-box alert"> I
                                    <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and
                                    correct</div>
                                <button name="submit" id="submit" class="success button">Refund</button>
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
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/3.3.4/jquery.inputmask.bundle.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    $(document).ready(function() {

        $("#refundAmount").inputmask({
            'alias': 'numeric',
            allowMinus: false,
            digits: 2,
            max: 99999.99,
            rightAlign: false
        });

        $('*[name=refundDate]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=referenceDateCheque]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=referenceDateTransfer]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
    });

    function validateForm() {
        var refundAmount = Number($("#refundAmount").val());
        var paidTotal = Number($("#paidTotal").val());
        var refundType = $("input[name='refund_type']:checked").val();

        var method = $("#method").val();
        var referenceNumberCheque = $("#referenceNumberCheque").val();
        var referenceDateCheque = $("#referenceDateCheque").val();

        var referenceNumberTransfer = $("#referenceNumberTransfer").val();
        var referenceDateTransfer = $("#referenceDateTransfer").val();
        var fileUploadPath = $("#fileUploadPath").val();
        var refundRemarks = $("#refundRemarks").val();

        if (refundAmount == "" || refundAmount == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter amount...!</span>");
            return false;
        } else if (refundAmount > paidTotal) {
            $("#info-box").empty().addClass("info-box").html("<span>Refund amount cannot be greater that paid total...!</span>");
            return false;
        } else if (refundType === 'full' && Math.abs(refundAmount - paidTotal) > 0.01) {
            $("#info-box").empty().addClass("info-box").html("<span>Full refund must equal the remaining paid total. Switch to Partial Refund for a smaller amount.</span>");
            return false;
        } else if (method == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select payment method...!</span>");
            return false;
        } else if (method == "cheque" && referenceNumberCheque == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter cheque #...!</span>");
            return false;
        } else if (method == "cheque" && referenceDateCheque == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter cheque date...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceNumberTransfer == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter slip #...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceDateTransfer == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter slip date...!</span>");
            return false;
        } else if (method == "banktransfer" && fileUploadPath == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please upload slip...!</span>");
            return false;
        } else if (refundRemarks == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter refund remarks...!</span>");
            return false;
        } else {
            return true;
        }
    }

    $("#method").on('change', function() {
        $("#chequeDiv").hide();
        $("#banktransferDiv").hide();

        var method = $(this).val();
        console.log(method);
        if (method == 'cheque') {
            $("#chequeDiv").show();
        }
        if (method == 'banktransfer') {
            $("#banktransferDiv").show();
        }
    });

    // Refund type toggle: refresh the amount default + the hint.
    $("input[name='refund_type']").on('change', function() {
        var paidTotal = Number($("#paidTotal").val());
        if (this.value === 'partial') {
            $("#refundAmount").val('');
            $("#refund_type_hint").text("Enter the amount being refunded now. The booking and bike will remain unchanged.");
        } else {
            $("#refundAmount").val(paidTotal);
            $("#refund_type_hint").text("Full refund will close the booking and release the bike.");
        }
    });
</script>