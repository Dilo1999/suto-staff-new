<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="large-12 columns">
    <h5>STOCK SUMMARY REPORT</h5>
    <div class="large-12 columns panel">

        <form action="" method="post">
            <div class="large-2 columns">
                <label for="">Location:</label>
                <select name="agent_id" id="agent_id">
                    <option value="all" selected>All Locations</option>
                    <?php
                    $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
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
                <button name="submit" class="button small warning" type="submit">Generate</button>
                <button type="button" class="button small success" id="export_button">Export</button>
            </div>
        </form>
    </div>

    <?php
    if (isset($_POST['submit'])) {     

        echo "<div class='large-12 columns'>";
        echo "<table class='display' style='width:100%;' id='example'>";
        echo "<thead>";
        echo "<tr>";
        echo "<td>Location</td>
        <td>Name</td>
        <td>Color</td>      
        <td>Status</td>     
        <td>Cycle Count</td>       
        </tr></thead>";

        $productRows = [];

        if ($_POST['agent_id'] == 'all') {
            $productQuery = "SELECT loc.name as locationName, pro.name, pro.color, pro.status, count(pro.id) as cycleCount 
            FROM products as pro
            JOIN locations as loc on pro.agent_id = loc.id
            WHERE pro.status IN ('available', 'damaged', 'unknown') AND pro.booked=:booked 
            GROUP BY pro.agent_id, pro.name, pro.color, pro.status
            ORDER BY pro.name, pro.color";

            $productSql = $db->prepare($productQuery);
            $productSql->execute(array(':booked' => "no"));
            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        } else {

            $productQuery = "SELECT loc.name as locationName, pro.name, pro.color, pro.status, count(pro.id) as cycleCount 
            FROM products as pro
            JOIN locations as loc on pro.agent_id = loc.id
            WHERE pro.status IN ('available', 'damaged', 'unknown') AND pro.booked=:booked AND pro.agent_id=:agent_id
            GROUP BY pro.agent_id, pro.name, pro.color, pro.status
            ORDER BY pro.name, pro.color";           
          

            $productSql = $db->prepare($productQuery);
            $productSql->execute(array(':booked' => "no", ':agent_id' => $_POST['agent_id']));
            $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($productRows as $productRows) {
            echo "<tr>";
            echo "<td>" . $productRows['locationName'] . "</td>";
            echo "<td>" . $productRows['name'] . "</td>";
            echo "<td>" . $productRows['color'] . "</td>";

            if ($productRows['status'] == 'available') {
                echo "<td><span class='radius success label'>Available</span></td>";
            } else if ($productRows['status'] == 'damaged') {
                echo "<td><span class='radius alert label'>Damaged</span></td>";
            } else {
                echo "<td><span class='radius alert label'>Unknown</span></td>";                
            }
            echo "<td>" . $productRows['cycleCount'] . "</td>";
            echo "</tr>";
        }
        echo "</table></div>";
    }
    ?>
    <hr>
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
            info: false,
            paging: false,
            lengthChange: false,
            responsive: true,
            searching: false,
            scrollX: false,
            lengthMenu: [
                [-1],
                ['All'],
            ]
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