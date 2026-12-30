<?php
if (!defined('direct')) {
    die('Sorry no direct access');
}
?>

<div class="large-12 columns">
    <h4>MANAGE USERS</h4>
    <!-- <input type="search" id="search" value="" placeholder="Search Users">
	<hr> -->
    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <th>Location:</th>
                <th>Role:</th>
                <td>ID Card #:</td>
                <td>Full Name:</td>
                <td>Contact #:</td>
                <td>User Name:</td>
                <th>Status:</th>
                <td style="text-align: right;">
                    <a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-user">Add New</a>
                </td>
            </tr>
        </thead>
        <tbody>
            <?php
            $usersQuery = "SELECT users.id, users.id_no, users.contact, users.fullname, users.username, users.status, users.level, loc.name 
			FROM sales_staff as users 
			JOIN locations as loc on users.agent_id = loc.id
			ORDER BY loc.id, users.fullname";

            $usersSql = $db->prepare($usersQuery);
            $usersSql->execute();
            $usersRows = $usersSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($usersRows as $usersRows) {
                echo "<tr>";
                echo "<td>" . $usersRows['name'] . "</td>";
                echo "<td><span class='radius primary label' style='color:white; text-transform: uppercase;'>{$usersRows['level']}</span></td>";

                echo "<td>" . $usersRows['id_no'] . "</td>";
                echo "<td>" . $usersRows['fullname'] . "</td>";
                echo "<td>" . $usersRows['contact'] . "</td>";
                echo "<td>" . $usersRows['username'] . "</td>";
                if ($usersRows['status'] == '1') {
                    echo "<td><span class='radius success label' style='color:white'>ACTIVE</span></td>";
                } else {
                    echo "<td><span class='radius primary label' style='color:white'>DEACTIVE</span></td>";
                }
                echo "<td style='text-align: right;'>
				<a class='radius label orange' href='" . $siteurl . "edit-user/" . $usersRows['id'] . "'>Edit</a>
				<a class='radius label blue' href='" . $siteurl . "reset-password/" . $usersRows['id'] . "'>Reset Password</a>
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
                [3, 'asc']
            ],
        });
    });
</script>