<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h4>Model Details:</h4>

    <?php
    if (isset($_GET['id'])) {
        $modelQuery = "SELECT * FROM models WHERE model_id=:model_id LIMIT 1";
        $modelSql = $db->prepare($modelQuery);
        $modelSql->execute(array(':model_id' => $_GET['id']));
        $modelCount = $modelSql->rowCount();

        if ($modelCount == 0) {
            echo "<div class='alert-box alert'>Model Not Found</div>";
        } else {
            $modelRows = $modelSql->fetch(PDO::FETCH_OBJ);
            
            ?>
            
            <fieldset class="large-12 panel columns">
                <div class='large-10 columns'>
                    <tr>
                        <td>Model : <?php echo $modelRows->model_name ?></td><br>    
                        <td>Color : <?php echo $modelRows->color ?></td><br>       
                        <td>Built Year : <?php echo $modelRows->built_year ?></td><br>         
                    </tr>
                </div>               
                <div class='large-2 columns' style="text-align: right;">
                    <tr>
                        <?php
                        echo " <a href='" . $siteurl . "add-model_price/" . $_GET['id'] . "' class='label radius success'>Add New Price</a>";
                        echo " <a href='" . $siteurl . "edit-model/" . $_GET['id'] . "' class='label radius orange'>Edit</a>";
                        echo " <a href='" . $siteurl . "view-model' class='label radius primary'>Back</a><br>";
                        ?>
                    </tr>
                </div>
            </fieldset>
            <hr>

            <h5>MODEL PRICES:</h5>
            <table id="example" class="display nowrap" style="width:100%;">
                <thead>
                    <tr>
                        <td>Created Date</td>
                        <td>Created By</td>                                            
                        <td style='text-align: right;'>Price</td>
                        <td style='text-align: right;'>Min. Advance</td>
                        <td style='text-align: right;'>Max. Discount</td>
                        <td style='text-align: right;'>Status</td>              
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $modelPriceQuery = "SELECT * FROM model_prices WHERE model_id=:model_id ORDER BY model_price_id  DESC";
                    $modelPriceSql = $db->prepare($modelPriceQuery);
                    $modelPriceSql->execute(array(':model_id' => $_GET['id']));
                    $modelPriceRows = $modelPriceSql->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($modelPriceRows as $modelPriceRows) {
                        echo "<tr>";
                        echo "<td>{$modelPriceRows['createdDate']}</td>"; 
                        echo "<td>{$modelPriceRows['createdBy']}</td>";                                                     
                        echo "<td style='text-align: right;'>" . number_format($modelPriceRows['sale_price'], 2) . "</td>";
                        echo "<td style='text-align: right;'>" . number_format($modelPriceRows['min_advance'], 2) . "</td>";
                        echo "<td style='text-align: right;'>" . number_format($modelPriceRows['max_discount'], 2) . "</td>";
                   
                        if($modelPriceRows['status'] == 0)  {
                            echo "<td style='text-align: right; text-transform: capitalize; color:red;'>Deativated</td>";
                        }
                        else {
                            echo "<td style='text-align: right; text-transform: capitalize; color:green;'>Active</td>";
                        }               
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