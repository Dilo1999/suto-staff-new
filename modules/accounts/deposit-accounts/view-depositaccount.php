<?php
if (!defined("direct")) {
	die("Sorry");
} ?>

<div class="large-12 columns">
	<h4>DEPOSIT ACCOUNTS</h4>
	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<td>Created Date:</td>
				<td>Created By:</td>
				<td>Account Name:</td>
				<td>Status:</td>
				<th>Is Default?:</th>
				<td style='text-align:right;'>
					<a class="radius success label" style="color:white" href="add-depositaccount">Add New</a>
				</td>
			</tr>
		</thead>
		<tbody>
			<?php
			$accountQuery = "SELECT * FROM deposit_accounts ORDER BY created_Date DESC";
			$accountSql = $db->prepare($accountQuery);
			$accountSql->execute();
			$accountRows = $accountSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($accountRows as $accountRows) {
				echo "<tr>";
				echo "<td>" . date("Y-m-d H:i:s", strtotime($accountRows["created_Date"])) . "</td>";
				echo "<td>{$accountRows["created_By"]}</td>";
				echo "<td>{$accountRows["depositaccount_Name"]}</td>";

				if ($accountRows["is_Active"]) {
					echo "<td><i class='fa fa-check' aria-hidden='true'></i></td>";
				} else {
					echo "<td><i class='fa fa-times' aria-hidden='true'></i></td>";
				}

				if ($accountRows["is_Default"]) {
					echo "<td><i class='fa fa-check' aria-hidden='true'></i></td>";
				} else {
					echo "<td><i class='fa fa-times' aria-hidden='true'></i></td>";
				}

				echo "<td style='text-align:right;'>	
				<a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . "edit-depositaccount/" . $accountRows['depositaccount_Id'] . "'>Edit</a>
				<a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "delete-depositaccount/" . $accountRows['depositaccount_Id'] . "'>Delete</a>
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

	if (window.history.replaceState) {
		window.history.replaceState(null, null, window.location.href);
	}

	$(document).ready(function() {

		$('#example').DataTable({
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
</script>