<?php
if (!defined('direct')) {
	die('Sorry no direct access');
}
?>

<div class="large-12 columns">
	<h4>MANAGE DISPATCHES</h4>

	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">Release Status:</label>
			<select name="release_status" id="release_status">
				<option value="no" selected>Penidng</option>
				<option value="yes">Released</option>
			</select>
		</div>
		<button type="submit" name="btnFilterForm" class="button success tiny" style="margin-top: 16px;">View</button>
		<hr>
	</form>

	<?php
	if (isset($_POST['btnFilterForm'])) {
		$release_status = ($_POST['release_status']);

	?>
		<table id="example" class="display nowrap" style="width:100%;">
			<thead>
				<tr>
					<th>#</th>
					<th>Location</th>
					<td>Booke On:</td>
					<td>Product:</td>
					<th>Customer:</th>
					<td>Reg #:</td>
					<td>Stickers:</td>
					<td>Is Signed?:</td>
					<td>Status:</td>
					<td>Action:</td>
				</tr>
			</thead>
			<tbody>
				<?php

				$dispatchQuery = "SELECT mem.id as member_id, mem.status, pro.id as product_id, mem.booked_date, pro.name as model, 
				pro.engine_no, pro.frame_no, pro.color, mem.id_no, mem.fullname, mem.contact_no, mem.type, mem.staff_referral, loc.name as location, proloc.name as productLocation, mem.dispatched, mem.dispatched_by, mem.dispatched_date, mem.released, mem.released_by, mem.released_date 
				FROM members as mem 
				LEFT JOIN member_products as mempro on mem.id=mempro.member_id
				LEFT JOIN products as pro on mempro.product_id=pro.id
				LEFT JOIN locations as loc on mem.agent_id = loc.id
				LEFT JOIN models as modl on mem.model_id = modl.model_id 
				LEFT JOIN locations as proloc on pro.agent_id = proloc.id 
				WHERE (mem.status = 'agreement_signed' OR mem.status = 'approved' OR mem.status = 'sold') AND (mempro.member_product_id IS NOT NULL) AND mem.released=:release_status
				ORDER BY mem.booked_date DESC";
				
				$dispatchSql = $db->prepare($dispatchQuery);
				$dispatchSql->execute(array(':release_status' => $release_status));
				$dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);

				foreach ($dispatchRows as $dispatchRows) {
					echo "<tr>";
					echo "<td>CUS-" . sprintf('%06d', $dispatchRows['member_id']) . "</td>";
					echo "<td>" . $dispatchRows['location'] . "</td>";
					echo "<td>" . date('Y-m-d H:i:s', strtotime($dispatchRows['booked_date'])) . "</td>";
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewProduct&id=" . $dispatchRows['product_id'] . "'>{$dispatchRows['model']} - {$dispatchRows['engine_no']} - {$dispatchRows['frame_no']}</td>";
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $dispatchRows['member_id'] . "'>{$dispatchRows['fullname']} - {$dispatchRows['id_no']}</td>";

					echo "<td><a class='radius blue label payments' href='" . $siteurl . "api.php?type=registrationsStatus&id=" . $dispatchRows['product_id'] . "'>View</a></td>";
					echo "<td><a class='radius blue label payments' href='" . $siteurl . "api.php?type=stickerStatus&id=" . $dispatchRows['product_id'] . "'>View</a></td>";

					if ($dispatchRows['type'] == 'installment' && $dispatchRows['status'] == 'agreement_signed') {
						echo "<td><span class='radius blue label'>YES</span></td>";
					} else if ($dispatchRows['type'] == 'installment' && $dispatchRows['status'] != 'agreement_signed') {
						echo "<td><span class='radius alert label'>Pending</span></td>";
					} else {
						echo "<td></td>";
					}

					if ($dispatchRows['dispatched'] == 'yes' && $dispatchRows['released'] == 'yes') {
						echo "<td><a class='radius success label payments' href='" . $siteurl . "api.php?type=dispatchedStatus&id=" . $dispatchRows['member_id'] . "'>Released</a></td>";
					} else if ($dispatchRows['dispatched'] == 'yes' && $dispatchRows['released'] == 'no') {
						echo "<td><a class='radius success label payments' href='" . $siteurl . "api.php?type=dispatchedStatus&id=" . $dispatchRows['member_id'] . "'>Ready to Release</a></td>";
					} else if ($dispatchRows['dispatched'] == 'no' && $dispatchRows['released'] == 'yes') {
						echo "<td><a class='radius success label payments' href='" . $siteurl . "api.php?type=dispatchedStatus&id=" . $dispatchRows['member_id'] . "'>Ready to Dispatch and Released</a></td>";
					} else {
						echo "<td><span class='radius alert label'>Dispatch Pending</span></td>";
					}

					if ((($dispatchRows['type'] == 'installment' || $dispatchRows['status'] == 'agreement_signed') || ($dispatchRows['type'] == 'cash' || $dispatchRows['status'] == 'approved')) && $dispatchRows['dispatched'] == 'no') {
						echo "<td><a class='radius label' style='color:white; background-color: purple;' href='" . $siteurl . "create-dispatch-note/" . $dispatchRows['member_id'] . "'>Make Dispatch</a></td>";
					} else if ($dispatchRows['dispatched'] == 'yes') {
						echo "<td>
					<a class='radius label' style='color:white; background-color: purple;' href='" . $siteurl . "dispatch-release/" . $dispatchRows['member_id'] . "'>Release</a>
					<a class='radius label' style='color:white; background-color: blue;' target='_blank' href='" . $siteurl . "print-dispatch-note/" . $dispatchRows['member_id'] . "'>Print Dispatch</a>
					</td>";
					} else if ($dispatchRows['status'] == 'sold' && $dispatchRows['dispatched'] == 'yes' && $dispatchRows['released'] == 'yes') {
						echo "<td><a class='radius label' style='color:white; background-color: blue;' target='_blank' href='" . $siteurl . "print-dispatch-note/" . $dispatchRows['member_id'] . "'>Print Dispatch</a></td>";
					} else {
						echo "<td></td>";
					}
					echo "</tr>";
				}
				?>
			</tbody>
		</table>
	<?php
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

    if (window.history.replaceState) {
		window.history.replaceState(null, null, window.location.href);
	}
	
	$(document).ready(function() {
	    
		$('#example').DataTable({
			lengthChange: true,
			responsive: true,
			searching: true,
			scrollX: false,
			ordering: false,
			lengthMenu: [
				[50, 100, 250, 500, -1],
				[50, 100, 250, 500, 'All'],
			]
		});
	});

	$("a.payments").colorbox({
		onComplete: function() {

		}
	});
</script>