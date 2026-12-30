<?php
if (!defined('direct')) {
    die('Sorry');
}
?>

<div class="large-12 columns">
    <h4>CYCLE MODELS</h4>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <td>Name:</td>
                <td>Build Year:</td>
                <td>Color:</td>
                <td style='text-align: right;'>Sale Price:</td>
                <td style='text-align: right;'>Max Discount:</td>
                <td style='text-align: right;'>Min Advance:</td>              
                <td style="text-align: right;">
                    <a class="radius success label" style="color:white" href="add-model">Add New</a>
                    <a class="radius success label" style="color:white" href="bulk-model">Bulk Upload Models</a>
                </td>
            </tr>
        </thead>
        <tbody>
            <?php
            $modelQuery = "SELECT modl.model_id, modl.model_name, modl.built_year, modl.color, modlp.sale_price, modlp.min_advance, modlp.max_discount
            FROM models modl
            LEFT JOIN model_prices modlp on modl.model_id=modlp.model_id AND modlp.status=1
            ORDER BY modl.model_name";
            $modelSql = $db->prepare($modelQuery);
            $modelSql->execute();
            $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($modelRows as $modelRows) {
                echo "<tr>";
                echo "<td>" . $modelRows['model_name'] . "</td>";
                echo "<td>" . $modelRows['built_year'] . "</td>";
                echo "<td>" . $modelRows['color'] . "</td>";
                echo "<td style='text-align: right;'>" . number_format($modelRows['sale_price'], 2) . "</td>";
                echo "<td style='text-align: right;'>" . number_format($modelRows['max_discount'], 2) . "</td>";
                echo "<td style='text-align: right;'>" . number_format($modelRows['min_advance'], 2) . "</td>";               
                echo "<td style='text-align: right;'>                
                <a style='color:orange;' href='" . $siteurl . "edit-model/" . $modelRows['model_id'] . "'><u>Edit</u></a>      
                <a style='color:blue;' href='" . $siteurl . "detail-model/" . $modelRows['model_id'] . "'><u>Detail</u></a>          
                <a style='color:red;' href='" . $siteurl . "delete-model/" . $modelRows['model_id'] . "'><u>Delete</u></a>                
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