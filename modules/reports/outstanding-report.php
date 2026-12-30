<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>OUTSTANDING REPORT</h5>

	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">From Date:</label>
			<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('y-m-d'); ?>">
			<label for="">To Date:</label>
			<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('y-m-d'); ?>">
		</div>

		<div class="large-2 columns">
			<button name="submit" class="button small warning" type="submit">Generate</button>
			<button type="button" class="button small success" id="export_button">Export</button>
		</div>

	</form>
	<?php

	if (isset($_POST['submit'])) {

		echo "<table class='display' style='width:100%; text-transform: capitalize;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<td>Booked Date</td>		
			<td>Id Card #</td>	
			<td>Customer</td>
			<td>Model</td>
			<td>Engine #</td>
			<td>Duration</td>					
			<td>Sale Price</td>
			<td>Discount</td>					
			<td>Advance</td>			
			<td>Principle</td>
			<td>Deal Amount</td>	
			<td>Paid</td>	
			<td>Balance</td>						
			</tr></thead><tbody>";

		$memQuery = "SELECT mem.id as member_id, mem.booked_date, mem.id_no, mem.fullname, pro.name, pro.engine_no, mem.sale_price, mem.max_discount, mem.special_discount, inst.duration, inst.balance
		FROM installments as inst
		JOIN members as mem on inst.user = mem.id
		JOIN member_products as mempro on mem.id = mempro.member_id
		JOIN products as pro on mempro.product_Id = pro.id
		WHERE mem.sale_type = 'installment' AND inst.balance > 0 AND DATE(mem.booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date)		
		ORDER by mem.booked_date";

		$memSql = $db->prepare($memQuery);
		$memSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
		$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);

		foreach ($memRows as $memRows) {
			echo "<tr>";
			echo "<td>" . date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) . "</td>";
			echo "<td>" . $memRows['id_no'] . "</td>";
			echo "<td>" . $memRows['fullname'] . "</td>";
			echo "<td>" . $memRows['name'] . "</td>";

			echo "<td style='color: blue;'>{$memRows['engine_no']}</td>";
			echo "<td>" . $memRows['duration'] . "</td>";

			echo "<td style='text-align:right;'>" . number_format($memRows['sale_price'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['max_discount'], 2) . "</td>";

			$payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'additionaladvance', 'bookingfee') LIMIT 1";
			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':member_id' => $memRows['member_id']));
			$payRows = $paySql->fetch(PDO::FETCH_ASSOC);
			$paid = (float) $payRows['paidAmount'];
			$principle = (float) ($memRows['sale_price'] - ($memRows['max_discount'] + $paid));
			$dealAmount = (float)((($principle * 0.025) * $memRows['duration']) + $principle);

			echo "<td style='text-align:right;'>" . number_format($paid, 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($principle, 2) . "</td>";

			$payInstQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('installment', 'final') LIMIT 1";
			$payInstSql = $db->prepare($payInstQuery);
			$payInstSql->execute(array(':member_id' => $memRows['member_id']));
			$payInstRows = $payInstSql->fetch(PDO::FETCH_ASSOC);
			$instPaid = (float) $payInstRows['paidAmount'];

			echo "<td style='text-align:right;'>" . number_format($dealAmount, 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($instPaid, 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['balance'], 2) . "</td>";
			echo "</tr>";
		}

		echo "<tbody>
		<tfoot>
		<tr>	
		<th></th>
		<th></th>
		<th></th>
		<th></th>
		<th></th>			
		<th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>
		<th style='text-align: right;'></th>
		<th style='text-align: right;'></th>
		<th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>		
		<th style='text-align: right;'></th>		
		</tr>		
		</tfoot>
		</table>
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
		$('.date').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});


		table = $('#example').DataTable({
			info: false,
			paging: false,
			lengthChange: false,
			responsive: true,
			searching: false,
			scrollX: false,
			ordering: false,
			lengthMenu: [
				[-1],
				['All'],
			],
			footerCallback: function(row, data, start, end, display) {
				var api = this.api(),
					data;

				var balance = 0;
				// converting to interger to find total
				var intVal = function(i) {
					return typeof i === 'string' ?
						i.replace(/[\$,]/g, '') * 1 :
						typeof i === 'number' ?
						i : 0;
				};

				var balance = api.column(12).data().reduce(function(a, b) {
					return intVal(a) + intVal(b);
				}, 0);

				// Update footer by showing the total with the reference of the column index 
				$(api.column(0).footer()).html('Total');
				$(api.column(12).footer()).empty().append(formatNumber(parseFloat(balance).toFixed(2)));
			}
		});
	});

	$("a.payments").colorbox({
		onComplete: function() {}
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
		var fileName = "Total_Sales_Report.";
		XLSX.writeFile(file, fileName + type);
	}

	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>