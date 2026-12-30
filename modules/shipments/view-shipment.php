<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="large-12 columns">
    <h4>SHIPMENTS</h4>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <td>Created Date:</td>
                <td>Created By:</td>
                <td>Shipment #:</td>
                <td>Container #:</td>
                <td>Cycles:</td>
                <td>Name:</td>
                <td>Estimated Date:</td>
                <td>Arrived Date:</td>
                <td>Cleared Date:</td>
                <td>Cleared Location:</td>
                <td>Status:</td>
                <td style="text-align: right;">
                    <a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-shipment">Add New</a>
                </td>
            </tr>
        </thead>
        <tbody>
            <?php
            $shipmentQuery = "SELECT ship.*, loc.name as locationName, count(pro.id) as cycleCount
            FROM shipments as ship
            LEFT JOIN products as pro on ship.shipment_id = pro.shipment_id 
            LEFT JOIN locations as loc on ship.agent_id = loc.id
            GROUP BY ship.shipment_id
            ORDER BY ship.date DESC";
            $shipmentSql = $db->prepare($shipmentQuery);
            $shipmentSql->execute();
            $shipmentRows = $shipmentSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($shipmentRows as $shipmentRows) {
                echo "<tr>";
                echo "<td>" . $shipmentRows['date'] . "</td>";
                echo "<td>" . $shipmentRows['created_by'] . "</td>";
                echo "<td>SH-" . sprintf("%06d", $shipmentRows['shipment_id'])  . "</td>";
                echo "<td>" . $shipmentRows['container_number'] . "</td>";
                echo "<td>" . $shipmentRows['cycleCount'] . "</td>";
                echo "<td>" . $shipmentRows['shipment_name'] . "</td>";
                echo "<td style='color:blue;'>" . $shipmentRows['estimated_date'] . "</td>";
                echo "<td style='color:blue;'>" . $shipmentRows['arrived_date'] . "</td>";
                echo "<td style='color:green;'>" . $shipmentRows['cleared_date'] . "</td>";
                echo "<td>" . $shipmentRows['locationName'] . "</td>";

                if ($shipmentRows['status'] == 'cleared') {
                    echo "<td><span class='radius success label'>Cleared</span></td>";
                    echo "<td style='text-align: right;'>          
                    <a href='" . $siteurl . "detail-shipment/" . $shipmentRows['shipment_id'] . "' class='label radius blue'>Detail</a>
                    <a href='" . $siteurl . "edit-shipment/" . $shipmentRows['shipment_id'] . "' class='label radius orange'>Edit</a>                                  			
				    </td>";
                } else {
                    echo "<td><span class='radius black label'>{$shipmentRows['status']}</span></td>";

                    echo "<td style='text-align: right;'>          
                    <a href='" . $siteurl . "detail-shipment/" . $shipmentRows['shipment_id'] . "' class='label radius blue'>Detail</a>
                    <a href='" . $siteurl . "edit-shipment/" . $shipmentRows['shipment_id'] . "' class='label radius orange'>Edit</a>
                    <a href='" . $siteurl . "delete-shipment/" . $shipmentRows['shipment_id'] . "' class='label radius alert'>Delete</a>                    			
				    </td>";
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
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    var table;
    $(document).ready(function() {
        table = $('#example').DataTable({
            lengthChange: true,
            responsive: true,
            searching: true,
            scrollX: false,
            lengthMenu: [
                [50, 100, 250, -1],
                [50, 100, 250, 'All'],
            ],
            order: [
                [0, 'desc']
            ],
        });
    });

    $("a.payments").colorbox({
        onComplete: function() {

        }
    });
</script>