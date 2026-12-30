<?php
if (!defined('direct')) {
	die('Sorry');
}
?>


<div class="large-12 columns">
	<h4>VIOLATIONS</h4>

	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<td>Date:</td>
				<th>Booked:</th>
				<th>Model/Product:</th>
				<th>Customer:</th>
				<td>Reg #:</td>
				<td>Violation Date:</td>
				<td>Ref #:</td>
				<td>Amount:</td>
				<td>Type:</td>
				<td>Status:</td>
				<td>Paid On:</td>
				<td>Remarks</td>
				<td style='text-align:right;'><a class="radius success label" style="color:white" href="add-violation">Add New</a></td>
			</tr>
		</thead>
		<tbody>
			<?php
			$violationQuery = "SELECT vio.*,  vio.type as violation_type,
			modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
			mem.booked_date, mem.type, mem.sale_type, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.financer_id,
			pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
			FROM violation as vio
			LEFT JOIN member_products as mempro on vio.product_id = mempro.product_id
			LEFT JOIN members as mem on mempro.member_id = mem.id			
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN models as modl on mem.model_id = modl.model_id
			ORDER BY vio.created_date DESC";

			$violationSql = $db->prepare($violationQuery);
			$violationSql->execute();
			$violationRows = $violationSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($violationRows as $violationRows) {
				echo "<tr>";

				echo "<td>                        
                <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($violationRows['created_date'])) . "</p>
                <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$violationRows['created_by']}</p>
                </td>";

				echo "<td>                        
                <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($violationRows['booked_date'])) . "</p>
                <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$violationRows['type']} - {$violationRows['sale_type']}</p>
                </td>";

				if (empty($violationRows['member_product_id'])) {
					echo "<td style='color: red;'>{$violationRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
				} else {
					echo "<td style='color: blue;'>{$violationRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$violationRows['engine_no']} - {$violationRows['frame_no']}</p></td>";
				}

				if (empty($violationRows['financer_id'])) {
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $violationRows['member_id'] . "'>{$violationRows['fullname']}
                	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$violationRows['id_no']} - {$violationRows['contact_no']}</p></td>";
				} else {
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $violationRows['member_id'] . "'>{$violationRows['fullname']} ({$violationRows['financer_name']})
                	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$violationRows['id_no']} - {$violationRows['contact_no']}</p></td>";
				}

				echo "<td>" . $violationRows['registration_number'] . "</td>";
				echo "<td>" . $violationRows['violation_date'] . "</td>";
				echo "<td>" . $violationRows['reference'] . "</td>";
				echo "<td style='text-align:right;'>" . number_format($violationRows['amount'], 2) . "</td>";

				if ($violationRows['violation_type'] == 'parking') {
					echo "<td><span class='radius alert label'>Parking</span></td>";
				} else {
					echo "<td><span class='radius alert label'>Late Fine</span></td>";
				}

				if ($violationRows['status'] == 'l_p') {
					echo "<td><span class='radius success label'>LITUS paid to MIRA</span></td>";
				} else if ($violationRows['status'] == 'c_p') {
					echo "<td><span class='radius success label'>Customer paid to MIRA</span></td>";
				} else if ($violationRows['status'] == 'c_p_l_p') {
					echo "<td><span class='radius success label'>Customer paid, LITUS paid to MIRA</span></td>";
				} else if ($violationRows['status'] == 'c_un_l_p') {
					echo "<td><span class='radius success label'>Customer unpaid, LITUS paid to MIRA</span></td>";
				} else if ($violationRows['status'] == 'c_p_l_un') {
					echo "<td><span class='radius success label'>Customer paid, LITUS unpaid to MIRA</span></td>";
				} else {
					echo "<td><span class='radius alert label'>Pending</span></td>";
				}

				echo "<td style='color:blue;'>" . $violationRows['paid_date'] . "</td>";
				echo "<td>" . $violationRows['remarks'] . "</td>";

				echo "<td style='text-align:right;'>
		    		<a style='color:orange;' href='" . $siteurl . "edit-violation/" . $violationRows['violation_id'] . "'><u>Edit</u></a>
		    		<a style='color:red;' href='" . $siteurl . "delete-violation/" . $violationRows['violation_id'] . "'><u>Delete</u></a>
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