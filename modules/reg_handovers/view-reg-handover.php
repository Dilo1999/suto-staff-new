<?php
if (!defined('direct')) {
	die('Sorry no direct access');
}
?>

<div class="large-12 columns">
	<h4>MANAGE REGISTRATION HAND-OVERS</h4>

	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<th>Created Date</th>
				<th>Created By</th>
				<td>Product:</td>
				<th>Customer:</th>
				<td><a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>create-reg-handover">Add New</a></td>
			</tr>
		</thead>
		<tbody>
			<?php

			$handoverQuery = "SELECT regh.*,
			modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
			mem.booked_date, mem.type, mem.sale_type, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.financer_id,
			pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
			FROM reg_handovers as regh			
			LEFT JOIN member_products as mempro on regh.product_id = mempro.product_id && regh.member_id = mempro.member_id
			LEFT JOIN members as mem on mempro.member_id = mem.id			
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN models as modl on mem.model_id = modl.model_id	
			ORDER BY regh.created_date DESC
			LIMIT 250";
			
			$handoverSql = $db->prepare($handoverQuery);
			$handoverSql->execute();
			$handoverRows = $handoverSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($handoverRows as $handoverRows) {
				echo "<tr>";

				echo "<td>" . date('Y-m-d H:i:s', strtotime($handoverRows['created_date'])) . "</td>";
				echo "<td><span class='radius blue label'>{$handoverRows['created_by']}</span></td>";

				echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewProduct&id=" . $handoverRows['product_id'] . "'>{$handoverRows['model']} - {$handoverRows['engine_no']} - {$handoverRows['frame_no']} ({$handoverRows['registration_number']})</td>";
				echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $handoverRows['member_id'] . "'>{$handoverRows['fullname']} - {$handoverRows['id_no']}</td>";

				echo "<td> <a class='label radius success' target='_blank' href='" . $siteurl . "print_reghandover/" . $handoverRows['reg_handover_id'] . "'><i class='fa fa-print' aria-hidden='true'></i></a>
				 <a class='label radius alert' href='" . $siteurl . "delete-reg-handover/" . $handoverRows['reg_handover_id'] . "'><i class='fa fa-trash' aria-hidden='true'></i></a></td>";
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