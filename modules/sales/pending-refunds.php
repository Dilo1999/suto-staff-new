<?php
if (!defined('direct')) {
    die('Sorry no direct access');
}
?>
<div class="large-12 columns">
    <h4>PENDING REFUNDS — Awaiting Refund Payment</h4>
    <p style="color: #555; font-size: 12px;">
        These bookings have had their product recalled by an admin. The customer is still waiting for the refund payment to be processed by the accounts team.
    </p>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <th>#</th>
                <th>Recalled Date:</th>
                <th>Customer:</th>
                <th>Original Model:</th>
                <th>Recalled By:</th>
                <th>Reason:</th>
                <th style='text-align: right;'>Paid Amount:</th>
                <th style='text-align: right;'>Actions:</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $memberQuery = "SELECT mem.*,
            modl.model_name, modl.built_year as model_year, modl.color as model_color,
            loc.name as showroom,
            staff.fullname as staff,
            recallStaff.fullname as recallStaff,
            cop.financer_name
            FROM members as mem
            LEFT JOIN models as modl on mem.model_id = modl.model_id
            JOIN locations as loc on mem.agent_id = loc.id
            JOIN sales_staff as staff on mem.registered_by = staff.id
            LEFT JOIN sales_staff as recallStaff on mem.released_for_refund_by = recallStaff.id
            LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
            WHERE mem.status = 'awaiting_refund'
            ORDER BY mem.released_for_refund_date DESC";

            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute();
            $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($memberRows as $memberRows) {
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id";
                $paySql = $db->prepare($payQuery);
                $paySql->execute(array(':member_id' => $memberRows['id']));
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];

                echo "<tr>";
                echo "<td>
                    <p class='radius label' style='color:white; background-color: orange; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";
                echo "<td>" . date('Y-m-d H:i', strtotime($memberRows['released_for_refund_date'])) . "</td>";
                echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}</p></td>";
                echo "<td>{$memberRows['model_name']}</td>";
                echo "<td>{$memberRows['recallStaff']}</td>";
                echo "<td style='font-size: 11px;'>" . htmlspecialchars($memberRows['release_reason']) . "</td>";
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";
                echo "<td style='text-align: right;'>
                    <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "refund-bookings/" . $memberRows['id'] . "'>Process Refund</a>
                    </td>";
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
