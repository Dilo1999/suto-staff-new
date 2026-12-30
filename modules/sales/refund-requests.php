<?php
if (!defined('direct')) {
    die('Sorry No Direct Access');
}

// View gate: admins, accounts (finance), and root can see the queue.
// Action gate (Process/Reject buttons): only accounts (finance) and root.
if (!preg_match('/root|admin|finance/', $_SESSION['user_level'])) {
    echo "<div class='alert-box alert'>You do not have permission to view refund requests.</div>";
    return;
}
$canProcess = preg_match('/root|finance/', $_SESSION['user_level']);

$filter = isset($_GET['filter']) && in_array($_GET['filter'], ['pending', 'approved', 'rejected', 'all']) ? $_GET['filter'] : 'pending';
?>
<div class="large-12 columns">
    <h4>REFUND REQUESTS</h4>
    <p style="color: #555; font-size: 12px;">
        Refund requests submitted by managers. Click <b>Process</b> to disburse the payment, or <b>Reject</b> to decline with a reason.
    </p>

    <div style="margin-bottom: 10px;">
        <a class="radius label" style="background-color: <?php echo $filter === 'pending' ? 'red' : '#888'; ?>; color: white;" href="<?php echo $siteurl; ?>refund-requests?filter=pending">Pending</a>
        <a class="radius label" style="background-color: <?php echo $filter === 'approved' ? 'green' : '#888'; ?>; color: white;" href="<?php echo $siteurl; ?>refund-requests?filter=approved">Approved</a>
        <a class="radius label" style="background-color: <?php echo $filter === 'rejected' ? 'orange' : '#888'; ?>; color: white;" href="<?php echo $siteurl; ?>refund-requests?filter=rejected">Rejected</a>
        <a class="radius label" style="background-color: <?php echo $filter === 'all' ? 'navy' : '#888'; ?>; color: white;" href="<?php echo $siteurl; ?>refund-requests?filter=all">All</a>
    </div>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <th>Req #</th>
                <th>Requested Date</th>
                <th>Customer</th>
                <th>Type</th>
                <th style="text-align: right;">Amount</th>
                <th>Requested By</th>
                <th>Reason</th>
                <th>Status</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $where = $filter === 'all' ? '' : 'WHERE r.status = :status';
            $sql = "SELECT r.*, mem.fullname, mem.id_no, mem.contact_no, mem.status as member_status,
                           reqStaff.fullname as requestedByName,
                           procStaff.fullname as processedByName
                    FROM refund_requests r
                    JOIN members mem ON r.member_id = mem.id
                    LEFT JOIN sales_staff reqStaff ON r.requested_by = reqStaff.id
                    LEFT JOIN sales_staff procStaff ON r.processed_by = procStaff.id
                    $where
                    ORDER BY r.requested_date DESC";

            $stmt = $db->prepare($sql);
            if ($filter !== 'all') {
                $stmt->execute(array(':status' => $filter));
            } else {
                $stmt->execute();
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $statusColor = 'red';
                if ($row['status'] === 'approved') $statusColor = 'green';
                if ($row['status'] === 'rejected') $statusColor = 'orange';

                echo "<tr>";
                echo "<td><b>#" . $row['id'] . "</b></td>";
                echo "<td>" . date('Y-m-d H:i', strtotime($row['requested_date'])) . "</td>";
                echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $row['member_id'] . "'>" . htmlspecialchars($row['fullname']) . "
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>" . htmlspecialchars($row['id_no']) . " - " . htmlspecialchars($row['contact_no']) . "</p></a></td>";
                echo "<td style='text-transform: capitalize;'>" . htmlspecialchars($row['refund_type']) . "</td>";
                echo "<td style='text-align: right;'>" . number_format($row['requested_amount'], 2) . "</td>";
                echo "<td>" . htmlspecialchars($row['requestedByName']) . "</td>";
                echo "<td style='font-size: 11px; white-space: normal;'>" . htmlspecialchars($row['request_reason']) . "</td>";
                echo "<td><span class='radius label' style='color:white; background-color: {$statusColor}; text-transform: uppercase;'>" . $row['status'] . "</span>";
                if ($row['status'] === 'approved' && !empty($row['processedByName'])) {
                    echo "<p style='font-size: 9px; margin-bottom:0px;'>by " . htmlspecialchars($row['processedByName']) . "</p>";
                }
                if ($row['status'] === 'rejected') {
                    echo "<p style='font-size: 9px; margin-bottom:0px; color:#a00;' title='" . htmlspecialchars($row['rejection_reason']) . "'>by " . htmlspecialchars($row['processedByName']) . "</p>";
                }
                echo "</td>";

                echo "<td style='text-align: right;'>";
                if ($row['status'] === 'pending') {
                    if ($canProcess) {
                        echo "<a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . "refund-bookings/" . $row['member_id'] . "?req_id=" . $row['id'] . "'>Process</a> ";
                        echo "<a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . "reject-refund-request/" . $row['id'] . "'>Reject</a>";
                    } else {
                        echo "<span style='color:#888; font-size:11px;' title='Only Accounts can process or reject requests'>view only</span>";
                    }
                } else {
                    echo "<span style='color:#888; font-size:11px;'>—</span>";
                }
                echo "</td>";
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>

<script type="text/javascript">
    $(document).ready(function() {
        $('#example').DataTable({
            lengthChange: true,
            responsive: true,
            searching: true,
            scrollX: false,
            order: [[1, 'desc']]
        });
    });

    $("a.payments").colorbox({});
</script>
