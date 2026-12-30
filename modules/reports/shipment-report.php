<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>SHIPMENT REPORT</h5>


	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">Container #:</label>
			<input type="text" id="container_number" name="container_number">
		</div>

		<div class="large-2 columns">
			<button name="submit" class="button small warning" type="submit">Search</button>
			<button type="button" class="button small success" id="export_button">Export</button>
		</div>

	</form>

	<?php

	if (isset($_POST['submit'])) {

		echo "<div class='large-12 columns'>";
		echo "<table class='display' style='width:100%; text-transform: capitalize;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<td>Shipment</td>		
			<td>Date</td>	
			<td>Container #</td>
			<td>Location</td>
			<td>Model</td>
			<td>Product</td>     
			<td>Customer</td>	
			<td>Type</td>	
			<td>Sub-Type</td>	
			<td>Status</td>	
			<td>Sale Price</td>
			<td>Max. Dis</td>		
			<td>Amount</td>		      		
			<td>Paid</td>				
			</tr></thead><tbody>";

		$shipQuery = "SELECT ship.shipment_name, ship.date, ship.container_number, 
		modl.model_name,
		pro.engine_no, pro.frame_no, 
		loc.name as locationName,
		mem.id_no, mem.fullname, mem.type, mem.sale_type, mem.status, mem.sale_price, mem.max_discount, (mem.sale_price - mem.max_discount) as price,
		(SELECT sum(amount) FROM payments WHERE user=mem.id AND type IN ('first', 'cash', 'bookingfee', 'additionaladvance') GROUP BY user LIMIT 1) as paidAmount
		FROM products as pro
		JOIN models as modl on pro.model_id = modl.model_id
		JOIN locations as loc on pro.agent_id = loc.id
		JOIN shipments as ship on pro.shipment_id = ship.shipment_id
		LEFT JOIN member_products as mempro on pro.id = mempro.product_id
		LEFT JOIN members as mem on mempro.member_id = mem.id
		WHERE ship.container_number=:container_number";

		$shipSql = $db->prepare($shipQuery);
		$shipSql->execute(array(':container_number' => $_POST['container_number']));
		$shipRows = $shipSql->fetchAll(PDO::FETCH_ASSOC);


		foreach ($shipRows as $shipRows) {
			echo "<tr>";
			echo "<td>" . $shipRows['shipment_name'] . "</td>";
			echo "<td>" . date('Y-m-d H:i:s', strtotime($shipRows['date'])) . "</td>";
			echo "<td>" . $shipRows['container_number'] . "</td>";
			echo "<td>" . $shipRows['locationName'] . "</td>";

			echo "<td>" . $shipRows['model_name'] . "</td>";
			echo "<td>" . $shipRows['engine_no'] . "</td>";
			echo "<td style='color: blue;'>{$shipRows['fullname']} {$shipRows['id_no']}</td>";
			echo "<td>" . $shipRows['type'] . "</td>";
			echo "<td>" . $shipRows['sale_type'] . "</td>";
			echo "<td style='color: blue;'>{$shipRows['status']}</td>";

			echo "<td style='text-align:right;'>" . number_format($shipRows['sale_price'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($shipRows['max_discount'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($shipRows['price'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($shipRows['paidAmount'], 2) . "</td>";
			echo "</tr>";
		}

		echo "</tbody></table>
		<br>";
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
	var table;
	$(document).ready(function() {

		table = $('#example').DataTable({
			info: false,
			paging: false,
			lengthChange: false,
			responsive: true,
			searching: false,
			scrollX: false,
			lengthMenu: [
				[-1],
				['All'],
			],
			order: [
				[0, 'asc']
			],
		});
	});

	$("a.payments").colorbox({
		onComplete: function() {

		}
	});

	function formatNumber(num) {
		return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
	}

	function fnExcelReport(type) {
		var data = document.getElementById('example');
		var file = XLSX.utils.table_to_book(data, {
			sheet: "sheet1"
		});
		XLSX.write(file, {
			bookType: type,
			bookSST: true,
			type: 'base64'
		});
		var fileName = "Shipment_Report.";
		XLSX.writeFile(file, fileName + type);
	}
	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>