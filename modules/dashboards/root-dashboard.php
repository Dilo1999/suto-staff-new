<?php
if (!defined('direct')) {
	die('sorry');
}
$dataPoints = array();
?>
<div class="large-12 columns">
	<h1 class="large-12 columns">ROOT DASHBOARD</h1>

	<hr>
	<!--DUE-->
	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>RECEIVABLES TOTAL:</legend>
			<hr>
			<table id="due_table" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>Year:</th>
						<th>Customers:</th>
						<th style='text-align: right;'>Balance:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$dueQuery = "SELECT YEAR(inst.date) as startYear, COUNT(inst.user) as customers, SUM(inst.balance) as balance FROM installments as inst GROUP BY YEAR(inst.date)";
					$dueSql = $db->prepare($dueQuery);
					$dueSql->execute();
					$dueRows = $dueSql->fetchAll(PDO::FETCH_ASSOC);
					foreach ($dueRows as $dueRows) {
						echo "<tr>";
						echo "<td>" . $dueRows['startYear'] . "</td>";
						echo "<td>" . $dueRows['customers'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($dueRows['balance'], 2) . "</td>";
						echo "</tr>";
					}
					?>
				</tbody>
				<tfoot>
					<tr>
						<th></th>
						<th></th>
						<th style='text-align: right;'></th>
					</tr>
				</tfoot>
			</table>
		</fieldset>
	</div>
	<!--------->


	<!--SALES-->
	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>SALES UP TO NOW:</legend>
			<hr>
			<table id="sales_table" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>Location:</th>
						<th style='text-align: right;'>Full-Cash Count:</th>
						<th style='text-align: right;'>Full-Cash Sale:</th>

						<th style='text-align: right;'>Installment Count:</th>
						<th style='text-align: right;'>Installment Sale:</th>

						<th style='text-align: right;'>Corporate Count:</th>
						<th style='text-align: right;'>Corporate Sale:</th>

						<th style='text-align: right;'>Total Count:</th>
						<th style='text-align: right;'>Total Sale:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$salesQuery = "SELECT loc.name,
					@FullCashCount:= (SELECT COUNT(mem.id) FROM members as mem WHERE mem.agent_id = loc.id AND mem.type = 'cash' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as FullCashCount,		
					
					@FullCashSale:= IFNULL((SELECT SUM(mem.sale_price - mem.max_discount) FROM members as mem WHERE mem.agent_id = loc.id AND mem.type = 'cash' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())),0) as FullCashSale,	
							
					@InstallmentCount:= (SELECT COUNT(mem.id) FROM members as mem WHERE mem.agent_id = loc.id AND mem.type = 'installment' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as InstallmentCount,	
					
					@InstallmentSale:= IFNULL((SELECT SUM(mem.min_advance) FROM members as mem WHERE mem.agent_id = loc.id AND mem.type = 'installment' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())), 0) as InstallmentSale,	
					
					@CorporateCount:= (SELECT COUNT(mem.id) FROM members as mem WHERE mem.agent_id = loc.id AND mem.type = 'corporate' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as CorporateCount,	
					
					@CorporateSale:= IFNULL((SELECT SUM(mem.sale_price - mem.max_discount) FROM members as mem WHERE mem.agent_id = loc.id AND mem.type = 'corporate' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())), 0) as CorporateSale,	
						
					(@FullCashCount + @InstallmentCount + @CorporateCount) as TotalCount,
					(@FullCashSale + @InstallmentSale + @CorporateSale) as TotalSale
					
					FROM locations as loc
					WHERE loc.status = 1;";
					$salesSql = $db->prepare($salesQuery);
					$salesSql->execute();
					$salesRows = $salesSql->fetchAll(PDO::FETCH_ASSOC);
					foreach ($salesRows as $salesRows) {
						if ($salesRows['TotalSale'] > 0) {
							echo "<tr>";
							echo "<td>" . $salesRows['name'] . "</td>";
							echo "<td style='text-align: right;'>" . number_format($salesRows['FullCashCount'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($salesRows['FullCashSale'], 2) . "</td>";

							echo "<td style='text-align: right;'>" . number_format($salesRows['InstallmentCount'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($salesRows['InstallmentSale'], 2) . "</td>";

							echo "<td style='text-align: right;'>" . number_format($salesRows['CorporateCount'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($salesRows['CorporateSale'], 2) . "</td>";

							echo "<td style='text-align: right;'>" . number_format($salesRows['TotalCount'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($salesRows['TotalSale'], 2) . "</td>";
							echo "</tr>";
						}
					}
					?>
				</tbody>
				<tfoot>
					<tr>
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
		</fieldset>
	</div>
	<!--------->

	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
	<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
	<script type="text/javascript" src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>

	<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
	<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
	<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
	<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

	<script type="text/javascript">
		$(document).ready(function() {

			$('#due_table').DataTable({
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
				footerCallback: function(row, data, start, end, display) {
					var api = this.api(),
						data;
					var dueTotal = 0;

					// converting to interger to find total
					var intVal = function(i) {
						return typeof i === 'string' ?
							i.replace(/[\$,]/g, '') * 1 :
							typeof i === 'number' ?
							i : 0;
					};

					var dueTotal = api.column(2).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

					// Update footer by showing the total with the reference of the column index 
					$(api.column(0).footer()).html('Total');
					$(api.column(2).footer()).empty().append(formatNumber(parseFloat(dueTotal).toFixed(2)));
				}
			});

			$('#sales_table').DataTable({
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
				footerCallback: function(row, data, start, end, display) {
					var api = this.api(),
						data;

					var FullCashCount = 0;
					var FullCashSale = 0;

					var InstallmentCount = 0;
					var InstallmentSale = 0;

					var CorporateCount = 0;
					var CorporateSale = 0;

					var TotalCount = 0;
					var TotalSale = 0;

					// converting to interger to find total
					var intVal = function(i) {
						return typeof i === 'string' ?
							i.replace(/[\$,]/g, '') * 1 :
							typeof i === 'number' ?
							i : 0;
					};

					var FullCashCount = api.column(1).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);
					var FullCashSale = api.column(2).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);


					var InstallmentCount = api.column(3).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);
					var InstallmentSale = api.column(4).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

					var CorporateCount = api.column(5).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);
					var CorporateSale = api.column(6).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);


					var TotalCount = api.column(7).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);
					var TotalSale = api.column(8).data().reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

					// Update footer by showing the total with the reference of the column index 
					$(api.column(0).footer()).html('Total');
					$(api.column(1).footer()).empty().append(parseFloat(FullCashCount));
					$(api.column(2).footer()).empty().append(formatNumber(parseFloat(FullCashSale).toFixed(2)));

					$(api.column(3).footer()).empty().append(parseFloat(InstallmentCount));
					$(api.column(4).footer()).empty().append(formatNumber(parseFloat(InstallmentSale).toFixed(2)));

					$(api.column(5).footer()).empty().append(parseFloat(CorporateCount));
					$(api.column(6).footer()).empty().append(formatNumber(parseFloat(CorporateSale).toFixed(2)));

					$(api.column(7).footer()).empty().append(parseFloat(TotalCount));
					$(api.column(8).footer()).empty().append(formatNumber(parseFloat(TotalSale).toFixed(2)));
				}
			});

		});

		function formatNumber(num) {
			return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
		}
	</script>
</div>