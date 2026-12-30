<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h4>Shipment Details:</h4>
    <?php
    if (isset($_GET['id'])) {
        $shipmentQuery = "SELECT * FROM shipments WHERE shipment_id=:shipment_id LIMIT 1";
        $shipmentSql = $db->prepare($shipmentQuery);
        $shipmentSql->execute(array(':shipment_id' => $_GET['id']));
        $shipmentCount = $shipmentSql->rowCount();

        if ($shipmentCount == 0) {
            echo "<div class='alert-box alert'>Shipment Not Found</div>";
        } else {

            $shipmentRows = $shipmentSql->fetch(PDO::FETCH_OBJ);
    ?>
            <fieldset class="large-12 panel columns">
                <div class='large-5 columns'>
                    <tr>
                        <td>Date : <?php echo $shipmentRows->date ?></td><br>
                        <td>Shipment # : SH-<?php echo sprintf("%06d", $shipmentRows->shipment_id) ?></td><br>
                        <td>Name : <?php echo $shipmentRows->shipment_name ?></td><br>
                        <td>Container # : SH-<?php echo $shipmentRows->container_number ?></td>
                    </tr>

                </div>
                <div class='large-5 columns'>
                    <tr>
                        <td>Status : <span style="color: red; text-transform: capitalize;"><?php echo $shipmentRows->status ?></span> </td><br>
                        <td>Estimated : <?php echo $shipmentRows->estimated_date ?></td><br>
                        <td>Arrived Date : <?php echo $shipmentRows->arrived_date ?></td><br>
                        <td>Cleared Date : <?php echo $shipmentRows->cleared_date ?></td>
                    </tr>
                </div>
                <div class='large-2 columns' style="text-align: right;">
                    <tr>
                        <?php
                        echo " <a href='" . $siteurl . "edit-shipment/" . $_GET['id'] . "' class='label radius orange'>Edit</a><br>";
                        echo " <a href='" . $siteurl . "view-shipment' class='label radius primary'>Back</a><br>";
                        ?>
                    </tr>
                </div>
            </fieldset>
            <hr>

            <h5>PRODUCTS UNDER THIS SHIPMENT:</h5>
            <table id="example" class="display nowrap" style="width:100%;">
                <thead>
                    <tr>
                        <td>Model</td>
                        <td>Engine #</td>
                        <td>Frame #</td>
                        <td>Sale Type</td>
                        <td>Status</td>
                        <td style='text-align: right;'>Price</td>
                        <td style='text-align: right;'>Min. Advance</td>
                        <td style='text-align: right;'>Max. Discount</td>
                        <td style="text-align: right;">
                            <?php echo " <a href='" . $siteurl . "add-shipment-product/" . $_GET['id'] . "' class='label radius success'>Add Products</a>"; ?>
                            <?php echo " <a href='" . $siteurl . "bulk-shipment-product/" . $_GET['id'] . "' class='label radius success'>Bulk Upload Products</a>"; ?>
                        </td>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $promoProductQuery = "SELECT * FROM products WHERE shipment_id=:shipment_id ORDER BY model_id, color";
                    $promoProductSql = $db->prepare($promoProductQuery);
                    $promoProductSql->execute(array(':shipment_id' => $_GET['id']));
                    $promoProductRows = $promoProductSql->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($promoProductRows as $promoProductRows) {
                        echo "<tr>";
                        echo "<td>{$promoProductRows['name']}</td>";
                        echo "<td>{$promoProductRows['engine_no']}</td>";
                        echo "<td>{$promoProductRows['frame_no']}</td>";
                        echo "<td style='text-transform: capitalize; color:blue; font-weight:bold;'>{$promoProductRows['sale_type']}</td>";

                        echo "<td style='text-transform: capitalize;'>{$promoProductRows['status']}</td>";

                        echo "<td style='text-align: right;'>" . number_format($promoProductRows['sale_price'], 2) . "</td>";
                        echo "<td style='text-align: right;'>" . number_format($promoProductRows['min_advance'], 2) . "</td>";
                        echo "<td style='text-align: right;'>" . number_format($promoProductRows['max_discount'], 2) . "</td>";
                        echo "<td style='text-align: right;'>                        
                        <a class='radius orange label' href='" . $siteurl . "edit-shipment-product/" . $_GET['id'] . "/" . $promoProductRows['id'] . "'>Edit</a>
                        <a class='radius alert label' href='" . $siteurl . "delete-shipment-product/" . $_GET['id'] . "/" . $promoProductRows['id'] . "'>Delete</a>                                        
                        </td>";
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
    <?php
        }
    }
    ?>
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
            info: true,
            responsive: true,
            lengthChange: false,
            searching: false,
            scrollX: false,
            lengthMenu: [
                [-1],
                ['All'],
            ]
        });
    });
</script>