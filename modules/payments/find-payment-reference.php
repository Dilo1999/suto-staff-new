<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>FIND PAYMENT BY REFERENCE #</h5>

	<form action="" method="post">
		<div class="large-6 columns">
			<label for="">Reference #:</label>
			<input type="text" id="referenceNumber" name="referenceNumber">
		</div>

		<div class="large-2 columns">
			<button name="submit" class="button small warning" type="submit">Find</button>
		</div>

	</form>

	<?php
	if (isset($_POST['submit'])) {
	?>
		<table id="example" class="display nowrap" style="width:100%;">
			<thead>
				<tr>
					<td>Paid Date</td>
					<td>Location</td>
					<td>Type</td>
					<td>Mode</td>
					<td>Product</td>
					<td>Customer</td>
					<td>Ref #</td>
					<td>Ref Date</td>
					<td>Taken by</td>
					<td>Settled</td>
					<td>Price</td>
				</tr>
			</thead>
			<tbody>
				<?php

				$payMasterQuery = "SELECT paym.id, paym.payment_date, paym.installment_id, paym.method, paym.amount, paym.referenceNumber, paym.referenceDate, paym.needDiscountApproval, paym.isSettled,
				mempro.member_product_id, 
				mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, 
				pro.id as product_id, pro.name as modelName, pro.engine_no,
				loc.id as locationId, loc.name as locationName, 
				staff.fullname as staffName
				FROM payment_master as paym
				JOIN locations as loc on paym.agent_id = loc.id
				JOIN members as mem on paym.user = mem.id
				JOIN member_products as mempro on mem.id = mempro.member_id
				JOIN products as pro on mempro.product_id = pro.id				
				JOIN sales_staff as staff on paym.taken_by = staff.id						
				WHERE paym.referenceNumber=:referenceNumber
				ORDER by paym.payment_date";

				$payMasterSql = $db->prepare($payMasterQuery);
				$payMasterSql->execute(array(':referenceNumber' => $_POST['referenceNumber']));
				$payMasterRows = $payMasterSql->fetchAll(PDO::FETCH_ASSOC);

				foreach ($payMasterRows as $payMasterQuery) {
					echo "<tr>";
					echo "<td>" . date('Y-m-d H:i:s', strtotime($payMasterQuery['payment_date'])) . "</td>";
					echo "<td>{$payMasterQuery['locationName']}</td>";

					if (empty($payMasterQuery['installment_id'])) {
						echo "<td style='color: red;'>Installment</td>";
					} else {
						echo "<td style='color: blue;'>Normal</td>";
					}

					echo "<td style='text-transform: capitalize;'>{$payMasterQuery['method']}</td>";

					if (empty($payMasterQuery['member_product_id'])) {
						echo "<td style='color: red;'>NO PRODUCT ASSIGNED YET</td>";
					} else {
						echo "<td style='color: blue;'>{$payMasterQuery['modelName']} ({$payMasterQuery['engine_no']})</td>";
					}
					echo "<td style='color: blue;'>{$payMasterQuery['fullname']} - {$payMasterQuery['id_no']}</td>";

					echo "<td>{$payMasterQuery['referenceNumber']}</td>";
					echo "<td>{$payMasterQuery['referenceDate']}</td>";
					echo "<td>{$payMasterQuery['staffName']}</td>";

					if ($payMasterQuery['isSettled']) {
						echo "<td><i class='fa fa-check-square-o' aria-hidden='true' style='color:green;'></i></td>";
					} else {
						echo "<td><i class='fa fa-window-close-o' aria-hidden='true' style='color:red;'></i></td>";
					}
					echo "<td style='text-align:right;'>" . number_format($payMasterQuery['amount'], 2) . "</td>";
					echo "</tr>";
				}
				?>
			</tbody>
		</table>
	<?php
	}
	?>



	<hr>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
	$(document).ready(function() {
		$('#example').DataTable({
			lengthChange: false,
			responsive: true,
			searching: false,
			scrollX: false,
			lengthMenu: [
				[-1],
				['All'],
			],
			order: [
				[1, 'desc']
			]
		});
	});

	function formatNumber(num) {
		return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
	}
</script>