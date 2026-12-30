<?php
if (!defined('direct')) {
    die('Sorry no direct access');
}
?>

<div class="large-12 columns">
    <h4>AVAILABLE PRODUCTS</h4>
    <table id="example" class="display nowrap" style="width:100%; overflow-x: scroll;">
        <thead>
            <tr>
                <th>Product</th>
                <th>Color</th>
                <th>Engine #</th>
                <th>Cash Price</th>
                <th>Max Discount</th>
                <th>Min Advance</th>
                <th>Booked</th>
                <th>Remarks</th>
                <th>Location</th>
                <th>Register</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $productQuery = "SELECT * FROM products WHERE status=:status ORDER BY name, color ASC";
            $productSql = $db->prepare($productQuery);
            $productSql->execute(array(':status' => '0'));
            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($productRows as $productRows) {
                echo "<tr>";
                echo "<td>" . $productRows['name'] . "</td>";
                echo "<td>" . $productRows['color'] . "</td>";
                echo "<td>" . $productRows['engine_no'] . "</td>";
                echo "<td>" . number_format($productRows['sale_price'], 2) . "</td>";
                echo "<td>" . number_format($productRows['discount'], 2) . "</td>";
                echo "<td>" . number_format($productRows['min_advance'], 2) . "</td>";

                $memberQuery = "SELECT * FROM members WHERE product=:product";
                $memberSql = $db->prepare($memberQuery);
                $memberSql->execute(array(':product' => $productRows['id']));
                $memberCount = $memberSql->rowCount();

                if ($memberCount > 0) {
                    $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($memberRows as $memberRows) {
                        $staffQuery = "SELECT * FROM sales_staff WHERE id='" . $memberRows['registered_by'] . "'";
                        $staffSql = $db->prepare($staffQuery);
                        $staffSql->execute();
                        $staffCount = $staffSql->rowCount();
                        if ($staffCount > 0) {

                            $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($staffRows as $staffRows) {
                                echo "<td><span class='radius primary label' style='color:white'>Booked for " . $memberRows['fullname'] . " - " . $memberRows['id_no'] . " - " . $memberRows['contact_no'] . " on " . date('M d Y', strtotime($memberRows['date'])) . " by " . $staffRows['fullname'] . "</span></td>";
                            }
                        } else {
                            echo "<td><span class='radius primary label' style='color:white'>Booked for " . $memberRows['fullname'] . " - " . $memberRows['id_no'] . " - " . $memberRows['contact_no'] . " on " . date('M d Y', strtotime($memberRows['date'])) . "</span></td>";
                        }
                    }
                } else {
                    echo "<td><span class='radius success label' style='color:white'>Available</span></td>";
                }

                echo "<td>" . $productRows['remarks'] . "</td>";

                $agentQuery = "SELECT * FROM locations WHERE id='" . $productRows['agent_id'] . "' LIMIT 1";
                $locationsql = $db->prepare($agentQuery);
                $locationsql->execute();
                $agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($agentRows as $agentRows) {
                    echo "<td>" . $agentRows['name'] . "</td>";
                }

                if ($memberCount > 0) {
                    echo "<td></td>";
                } else {
                    echo "<td><a class='radius success label' style='color:white' href='" . $siteurl . "register-customer/" . $productRows['id'] . "'>Register</a></td>";
                }
                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    $(document).ready(function() {
        var table = $('#example').DataTable({
            responsive: true,
            scrollX: true,
            lengthMenu: [
                [100, 250, -1],
                [100, 250, 'All'],
            ],
        });
    });
</script>