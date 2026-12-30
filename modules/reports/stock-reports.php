<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="large-12 columns">
    <h5>STOCK REPORT</h5>

    <form action="" method="post">
        <div class="large-2 columns">
            <label for="">Location:</label>
            <select name="agent_id" id="agent_id">
                <option value="all" selected>All Locations</option>
                <?php
                $locationsQuery = "SELECT * FROM locations WHERE type != 'office' AND status = '1' ORDER BY name ASC";
                $locationsSql = $db->prepare($locationsQuery);
                $locationsSql->execute();
                $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($locationsRows as $locationsRows) {
                    echo "<option value=" . $locationsRows['id'] . ">" . $locationsRows['name'] . "</option>";
                }
                ?>
            </select>
        </div>
        <div class="large-2 columns">
            <label for="">Condition:</label>
            <select name="conditions" id="conditions">
                <option value="all" selected>All Condition</option>
                <option value="new">New</option>
                <option value="used">Used</option>
                <option value="damaged">Damaged</option>
                <option value="unknown">Unknown</option>
            </select>
        </div>
        <div class="large-2 columns">
            <button name="submit" class="button small warning" type="submit">Generate</button>
            <button type="button" class="button small success" id="export_button">Export</button>
        </div>
    </form>

    <?php

    if (isset($_POST['submit'])) {

        echo "<div class='large-12 columns'>";
        echo "<table class='display' style='width:100%;' id='example'>";
        echo "<thead>";
        echo "<tr>";
        echo "<td>Location</td>
        <td>Name</td>
        <td>Engine #</td>
        <td>Frame #</td>
        <td>Color</td>        
        <td>Built_year #</td>       
        <td>Reg. #</td>  
        <td>Pay Options</td>  
        <td>Original Container. #</td>   
        <td>Staff Container. #</td> 
        <td>Status</td>
        <td>Condition</td>
        <td>Price</td>
        <td>Max. Discount</td>
        <td>Min. Advance</td>
        </tr></thead>";

        $productRows = [];

        if ($_POST['agent_id'] == 'all' && $_POST['conditions'] == 'all') {

            $productQuery = "SELECT pro.*, loc.name as locationName 
            FROM products as pro
            JOIN locations as loc on pro.agent_id = loc.id
            WHERE pro.status IN ('available', 'damaged', 'unknown') AND pro.booked=:booked
            ORDER BY pro.model_id";
            $productSql = $db->prepare($productQuery);
            $productSql->execute(array(':booked' => "no"));
            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        } else if ($_POST['agent_id'] != 'all' && $_POST['conditions'] == 'all') {

            $productQuery = "SELECT pro.*, loc.name as locationName 
            FROM products as pro
            JOIN locations as loc on pro.agent_id = loc.id
            WHERE pro.status IN ('available', 'damaged', 'unknown') AND pro.booked=:booked AND pro.agent_id=:agent_id
            ORDER BY pro.model_id";
            $productSql = $db->prepare($productQuery);
            $productSql->execute(array(':booked' => "no", ':agent_id' => $_POST['agent_id']));
            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        } else if ($_POST['agent_id'] == 'all' && $_POST['conditions'] != 'all') {

            $productQuery = "SELECT pro.*, loc.name as locationName 
            FROM products as pro
            JOIN locations as loc on pro.agent_id = loc.id
            WHERE pro.status IN ('available', 'damaged', 'unknown') AND pro.booked=:booked AND pro.conditions=:conditions
            ORDER BY pro.model_id";
            $productSql = $db->prepare($productQuery);
            $productSql->execute(array(':booked' => "no", ':conditions' => $_POST['conditions']));
            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $productQuery = "SELECT pro.*, loc.name as locationName 
            FROM products as pro
            JOIN locations as loc on pro.agent_id = loc.id
            WHERE pro.status IN ('available', 'damaged', 'unknown') AND pro.booked=:booked AND pro.conditions=:conditions AND pro.agent_id=:agent_id
            ORDER BY pro.model_id";
            $productSql = $db->prepare($productQuery);
            $productSql->execute(array(':booked' => "no", ':agent_id' => $_POST['agent_id'], ':conditions' => $_POST['conditions']));
            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($productRows as $productRows) {
            echo "<tr>";
            echo "<td>" . $productRows['locationName'] . "</td>";
            echo "<td>" . $productRows['name'] . "</td>";
            echo "<td>" . $productRows['engine_no'] . "</td>";
            echo "<td>" . $productRows['frame_no'] . "</td>";
            echo "<td>" . $productRows['color'] . "</td>";
            echo "<td>" . $productRows['built_year'] . "</td>";
            echo "<td>" . $productRows['registration_number'] . "</td>";
            
            echo "<td style='text-transform: uppercase; font-weight: bold;'>" . $productRows['sale_type'] . "</td>";
            
            echo "<td>" . $productRows['container_number'] . "</td>";
            echo "<td>" . $productRows['remarks'] . "</td>";

            if ($productRows['status'] == 'available') {
                echo "<td><span class='radius success label' style='text-transform: uppercase;'>available</span></td>";
            } else if ($productRows['status'] == 'booked') {
                echo "<td><span class='radius blue label' style='text-transform: uppercase;'>booked</span></td>";
            } else if ($productRows['status'] == 'sold') {
                echo "<td><span class='radius purple label' style='text-transform: uppercase;'>sold</span></td>";
            } else if ($productRows['status'] == 'damaged') {
                echo "<td><span class='radius alert label' style='text-transform: uppercase;'>damaged</span></td>";
            } else if ($productRows['status'] == 'unknown') {
                echo "<td><span class='radius alert label' style='text-transform: uppercase;'>unknown</span></td>";
            } else {
                echo "<td><span class='radius alert label' style='text-transform: uppercase;'></span></td>";
            }

            if ($productRows['conditions'] == 'new') {
                echo "<td><span class='radius success label'>NEW</span></td>";
            } else if ($productRows['conditions'] == 'used') {
                echo "<td><span class='radius warning label'>USED</span></td>";
            } else if ($productRows['conditions'] == 'unknown') {
                echo "<td><span class='radius alert label'>Unknown</span></td>";
            } else {
                echo "<td><span class='radius alert label'>DAMAGED</span></td>";
            }

            echo "<td style='text-align:right;'>" . number_format($productRows['sale_price'], 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($productRows['max_discount'], 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($productRows['min_advance'], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table><br>";
    }
    ?>
</div>


<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    var table;
    $(document).ready(function() {
        table = $('#example').DataTable({
            info: true,
            paging: false,
            lengthChange: false,
            responsive: true,
            searching: false,
            scrollX: false,
            lengthMenu: [
                [-1],
                ['All'],
            ],
            order: [
                [1, 'asc']
            ],
        });
    });

    function fnExcelReport(type) {
        var data = document.getElementById('example');
        var file = XLSX.utils.table_to_book(data, {
            sheet: "sheet1"
        });
        XLSX.write(file, {
            bookType: type,
            bookSST: true,
            type: 'base64'
        });
        var fileName = "Stock_Report.";
        XLSX.writeFile(file, fileName + type);
    }

    document.getElementById('export_button').addEventListener('click', () => {
        fnExcelReport('xlsx');
    });
</script>