<?php
if (!defined("direct")) {
	die("Sorry");
} ?>

<div class="large-12 columns">
	<h4>PAYMENTS PENDING APPROVALS </h4>

	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<td>Paid Date</td>
				<td>Location</td>
				<td>Mode</td>
				<td>Product</td>
				<td>Customer</td>
				<td>Taken by</td>
				<td>Amount</td>
				<td>Discount</td>
				<td>Remarks</td>
				<td>Action</td>
			</tr>
		</thead>
		<tbody>
			<?php

			$payQuery = "SELECT paym.payment_date, paym.method, paym.amount, paym.max_discount, paym.referenceNumber, paym.remarks,
			mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, 
			pro.id as product_id, pro.name as modelName, pro.engine_no, 
			loc.name as locationName, staff.fullname as staffName,
			paym.id as paymaster_id
			FROM payment_master as paym
			LEFT JOIN locations as loc on paym.agent_id = loc.id
			LEFT JOIN members as mem on paym.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on paym.taken_by = staff.id
			WHERE paym.needDiscountApproval=1 AND paym.isDiscountApproved = 'no'	
			ORDER by paym.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute();
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($payRows as $payRows) {
				echo "<tr>";
				echo "<td>" . date('Y-m-d H:i:s', strtotime($payRows['payment_date'])) . "</td>";
				echo "<td>" . $payRows['locationName'] . "</td>";
				echo "<td style='text-transform: capitalize;'>" . $payRows['method'] . "</td>";

				if (empty($payRows['member_product_id'])) {
					echo "<td style='color: red;'>NO PRODUCT ASSIGNED YET</td>";
				} else {
					echo "<td style='color: blue;'>{$payRows['modelName']} ({$payRows['engine_no']})</td>";
				}
				echo "<td style='color: blue;'>{$payRows['fullname']} - {$payRows['id_no']}</td>";


				echo "<td>" . $payRows['staffName'] . "</td>";
				echo "<td style='text-align:right;'>" . number_format($payRows['amount'], 2) . "</td>";
				echo "<td style='text-align:right;'>" . number_format($payRows['max_discount'], 2) . "</td>";
				echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $payRows['remarks'] . "</td>";
				echo "<td style='text-align:right;'>					
				<a class='radius label' style='color:white; background-color: blue;' href='" . $siteurl . "approve-payment/" . $payRows['paymaster_id'] . "'>Approval</a>					
				</td>";
				echo "</tr>";
			}
			?>
		</tbody>
	</table>
	<hr>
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