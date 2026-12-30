<?php
if (!defined('direct')) {
    die('Sorry no direct access');
}
?>

<div class="large-12 columns">
    <h4>MANAGE SHOWROOM</h4>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <th>Showroom:</th>
                <th>Tite:</th>
                <th>Address:</th>
                <td>Contact #:</td>
                <td>Email:</td>
                <td>Type:</td>
                <th>Status:</th>
                <td style="text-align: right;">
                    <a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-location">Add New</a>
                </td>
            </tr>
        </thead>
        <tbody>
            <?php
            $agentQuery = "SELECT * FROM locations ORDER BY name";
            $locationsql = $db->prepare($agentQuery);
            $locationsql->execute();
            $agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($agentRows as $agentRows) {
                echo "<tr>";
                echo "<td>" . $agentRows['name'] . "</td>";
                echo "<td>" . $agentRows['title'] . "</td>";
                echo "<td>" . $agentRows['address'] . "</td>";
                echo "<td>" . $agentRows['contact'] . "</td>";
                echo "<td>" . $agentRows['email'] . "</td>";

                if ($agentRows['type'] == 'showroom') {
                    echo "<td><span class='radius success label' style='color:white'>SHOWROOM</span></td>";
                } else if ($agentRows['type'] == 'warehouse') {
                    echo "<td><span class='radius success label' style='color:white'>WAREHOUSE</span></td>";
                } else {
                    echo "<td><span class='radius primary label' style='color:white'>OFFICE</span></td>";
                }

                if ($agentRows['status'] == '1') {
                    echo "<td><span class='radius success label' style='color:white'>ACTIVE</span></td>";
                } else {
                    echo "<td><span class='radius primary label' style='color:white'>DEACTIVE</span></td>";
                }
                echo "<td style='text-align:right;'>
                <a class='radius label orange' href='" . $siteurl . "edit-showroom/" . $agentRows['id'] . "'>Edit</a>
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
<script type="text/javascript" src="https://unpkg.com/sweetalert2@7.12.15/dist/sweetalert2.all.js"></script>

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
                [0, 'asc']
            ],
        });
    });

    // $("a.payments").colorbox({
    // 	onComplete: function() {
    // 		$("select").minimalect();
    // 	}
    // });

    // $('#search').on('keyup click', function() {
    // 	var search = $("#search").val();
    // 	$.get("<?php echo $siteurl; ?>api.php?type=search_users&id=null&term=" + search + "", function(data) {
    // 		$("tbody").html(data);
    // 	});
    // });
</script>