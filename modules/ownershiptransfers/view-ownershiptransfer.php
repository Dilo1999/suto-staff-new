<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h4>OWNERSHIP TRANSFERS</h4>

	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<td>Created:</td>
				<td>Created By:</td>
				<td>Product / Customer:</td>
				<td>Reg #:</td>
				<td>Ref #:</td>
				<td>Sumbitted On:</td>
				<td>Paid On:</td>
				<td>Collected On:</td>
				<td>Amount:</td>
				<td>Status:</td>
				<td><a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-ownershiptransfer">Add New</a></td>
			</tr>
		</thead>
		<tbody>
			<?php
			$ownQuery = "SELECT own.*, pro.id as product_id, pro.engine_no, pro.frame_no, pro.name as model, mem.id as member_id, mem.fullname, mem.id_no, mem.contact_no 
			FROM ownershiptransfer as own
			JOIN products as pro on own.product_id = pro.id
			JOIN members as mem on pro.id = mem.product
			ORDER BY own.created_date DESC;";

			$ownSql = $db->prepare($ownQuery);
			$ownSql->execute();
			$ownRows = $ownSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($ownRows as $ownRows) {
				echo "<tr>";
				echo "<td>" . $ownRows['created_date'] . "</td>";
				echo "<td>" . $ownRows['created_by'] . "</td>";
				echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewProductCustomer&id=" . $ownRows['product_id'] . "'>{$ownRows['model']} - {$ownRows['engine_no']} - {$ownRows['fullname']}</td>";

				echo "<td>" . $ownRows['registration_number'] . "</td>";
				echo "<td>" . $ownRows['reference'] . "</td>";

				echo "<td style='color:blue;'>" . $ownRows['submitted_date'] . "</td>";
				echo "<td style='color:blue;'>" . $ownRows['paid_date'] . "</td>";
				echo "<td style='color:blue;'>" . $ownRows['collected_date'] . "</td>";

				echo "<td style='text-align:right;'>" . number_format($ownRows['amount'], 2) . "</td>";

				if ($ownRows['status'] == 'collected') {
					echo "<td><span class='radius success label'>Collected</span></td>";
				} else if ($ownRows['status'] == 'paid') {
					echo "<td><span class='radius success label'>Paid</span></td>";
				} else if ($ownRows['status'] == 'submitted') {
					echo "<td><span class='radius black label'>Submitted</span></td>";
				} else {
					echo "<td><span class='radius black label'>Drafted</span></td>";
				}

				if (preg_match("/root/", $_SESSION['user_level']) or preg_match("/admin/", $_SESSION['user_level'])) {
					echo "<td>
		        	<a style='color:orange;' href='" . $siteurl . "edit-ownershiptransfer/" . $ownRows['ownershiptransfer_id'] . "'><u>Edit</u></a>
		        	<a style='color:red;' href='" . $siteurl . "delete-ownershiptransfer/" . $ownRows['ownershiptransfer_id'] . "'><u>Delete</u></a>
		        	</td>";
				} else {
					echo "<td>					
					<a style='color:orange;' href='" . $siteurl . "edit-ownershiptransfer/" . $ownRows['ownershiptransfer_id'] . "'><u>Edit</u></a>		        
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

	$("a.payments").colorbox({
		onComplete: function() {

		}
	});
</script>