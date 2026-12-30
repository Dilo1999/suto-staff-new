<?php
if (!defined('direct')) {
    die('Sorry no direct access');
}
?>

<div class="large-12 columns">
    <h4>MANAGE BLACK-LIST CUSTOMERS</h4>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <th>ID Card #:</th>
                <td>Full Name:</td>
                <td style="text-align: right;">
                    <a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-blacklist">Add New</a>
                </td>
            </tr>
        </thead>
        <tbody>
            <?php
            $blacklistQuery = "SELECT * FROM blacklist_customers ORDER BY id_no";
            $blacklistSql = $db->prepare($blacklistQuery);
            $blacklistSql->execute();
            $blacklistRows = $blacklistSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($blacklistRows as $blacklistRows) {
                echo "<tr>";
                echo "<td>" . $blacklistRows['id_no'] . "</td>";
                echo "<td>" . $blacklistRows['fullname'] . "</td>";

                echo "<td style='text-align: right;'>
				<a class='radius label orange' href='" . $siteurl . "edit-blacklist/" . $blacklistRows['id'] . "'>Edit</a>		
                <a class='radius label alert' href='" . $siteurl . "delete-blacklist/" . $blacklistRows['id'] . "'>Delete</a>			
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
            ]
        });
    });
</script>