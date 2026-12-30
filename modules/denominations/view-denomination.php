<?php
if (!defined("direct")) {
	die("Sorry");
} ?>

<div class="large-12 columns">
	<h4>DENOMINATIONS</h4>
	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<td>Date:</td>
				<th>Location:</th>
				<td>Created By</td>
				<td>Remarks</td>
				<td style='text-align:right;'>Denominaion Total</td>
				<td style='text-align:right;'>System Total</td>
				<td style='text-align:right;'>Difference Total</td>
				<td style='text-align:right;'><a class="radius success label" style="color:white" href="add-denomination">Add New</a></td>
			</tr>
		</thead>
		<tbody>
			<?php
			$denoRows = [];

			if (preg_match("/root/", $_SESSION['user_level'])) {
				$denoQuery = "SELECT deno.*, loc.name as locationName
				FROM denominations as deno
				JOIN locations as loc on deno.location_Id=loc.id
				ORDER BY deno.denomination_Date DESC";

				$denoSql = $db->prepare($denoQuery);
				$denoSql->execute();
				$denoRows = $denoSql->fetchAll(PDO::FETCH_ASSOC);
			} else {

				$denoQuery = "SELECT deno.*, loc.name as locationName
				FROM denominations as deno
				JOIN locations as loc on deno.location_Id=loc.id
				WHERE deno.location_Id=:location_Id
				ORDER BY deno.denomination_Date DESC";

				$denoSql = $db->prepare($denoQuery);
				$denoSql->execute(array(':location_Id' => $_SESSION["agent_id"]));
				$denoRows = $denoSql->fetchAll(PDO::FETCH_ASSOC);
			}

			foreach ($denoRows as $denoRows) {
				echo "<tr>";
				echo "<td>" . date("Y-m-d H:i:s", strtotime($denoRows["denomination_Date"])) . "</td>";
				echo "<td>" . $denoRows["locationName"] . "</td>";
				echo "<td>" . $denoRows["created_By"] . "</td>";
				echo "<td>" . $denoRows["remarks"] . "</td>";
				echo "<td style='text-align:right;'>" .	number_format($denoRows["total_Amount"], 2) . "</td>";
				echo "<td style='text-align:right;'>" .	number_format($denoRows["system_Amount"], 2) . "</td>";
				echo "<td style='text-align:right;'>" .	number_format($denoRows["difference_Amount"], 2) . "</td>";

				if (preg_match("/root/", $_SESSION['user_level'])) {
					echo "<td style='text-align:right;'>				
					<a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "delete-denomination/" . $denoRows['denomination_Id'] . "'>Delete</a>
					<a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . "print_denomination/" . $denoRows['denomination_Id'] . "'>Print</a>
					</td>";
				} else {
					echo "<td style='text-align:right;'>	
					<a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . "print_denomination/" . $denoRows['denomination_Id'] . "'>Print</a>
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
</script>