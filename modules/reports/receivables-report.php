<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>RECEIVABLES REPORT</h5>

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

		echo "<table class='display' style='width:100%;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<td>Booked Date</td>			
		<td>Location</td>			
		<td>Type</td>	
		<td>Customer</td>      	 
		<td>Duration</td>     
		<td>Price</td>
		<td>Discount</td>
		<td>Advance</td>
		<td>Principle</td>	
		<td>Installment Charge</td>			
		<td>Lease Total</td>			
		<td>Paid Total</td>
		<td>Balance Total</td>				
		</tr></thead><tbody>";

		$memQuery = "SELECT mem.id, mem.booked_date, loc.name as locationName, mem.type, mem.fullname, mem.id_no, pro.engine_no, modl.model_name,
		@duration := mem.installment_duration as duration, 
		@sale_price := mem.sale_price as sale_price, 
		@max_discount := mem.max_discount as max_discount,
		@min_advance := mem.min_advance as min_advance, 
		@subtotal := (@sale_price - (@max_discount + @min_advance)) as principle,
		@installmentCharge := IF(mem.financial_charge = 'yes', (@subtotal * 0.025), 0) as installmentCharge,
		@totalInstallmentCharge := (@installmentCharge * @duration) as totalInstallmentCharge,
		@leaseTotal := (@totalInstallmentCharge + @subtotal) as leaseTotal,		

        @paidAmount := 
        IFNULL((SELECT sum(amount) 
        FROM payments 
        WHERE user=mem.id AND type NOT IN ('first', 'bookingfee', 'additionaladvance') AND payment_date >= mem.booked_date
        GROUP BY user
        LIMIT 1), 0) as paidAmount,		
        
		@balanceAmount := (@leaseTotal - @paidAmount) as balanceAmount
		
		FROM members as mem
		JOIN installments as inst on mem.id = inst.user
		JOIN member_products as mempro on mem.id = mempro.member_id
		JOIN products as pro on mempro.product_id = pro.id
		JOIN models as modl on pro.model_id = modl.model_id
		JOIN locations as loc on mem.agent_id = loc.id
		WHERE mem.sale_type = 'installment' AND inst.status = 'active' AND mem.booked_date BETWEEN :from_date AND :to_date
		ORDER by mem.booked_date";

		$memSql = $db->prepare($memQuery);
		$memSql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date']));
		$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);

		foreach ($memRows as $memRows) {
			echo "<tr>";
			echo "<td>" . $memRows['booked_date'] . "</td>";
			echo "<td>" . $memRows['locationName'] . "</td>";
			echo "<td style='text-transform: capitalize;'>" . $memRows['type'] . "</td>";
			echo "<td style='text-transform: capitalize;'>{$memRows['fullname']} - ({$memRows['id_no']}) {$memRows['model_name']} ({$memRows['engine_no']}) - ({$memRows['balanceAmount']})</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['duration'], 0) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['sale_price'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['max_discount'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['min_advance'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['principle'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['totalInstallmentCharge'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['leaseTotal'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['paidAmount'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['balanceAmount'], 2) . "</td>";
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
		<th></th>
		<th></th>
		<th></th>
		<th></th>
		<th></th>
		<th style='text-align: right;'></th>
		<th style='text-align: right;'></th>
		<th style='text-align: right;'></th>		
		</tr>		
		</tfoot>
		</table>
		<br>";
	}
	?>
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
			lengthMenu: [
				[-1],
				['All'],
			],
			order: [
				[1, 'asc']
			],
			footerCallback: function(row, data, start, end, display) {
				var api = this.api(),
					data;

				var leaseTotal = 0;
				var paidAmount = 0;
				var balanceAmount = 0;

				// converting to interger to find total
				var intVal = function(i) {
					return typeof i === 'string' ?
						i.replace(/[\$,]/g, '') * 1 :
						typeof i === 'number' ?
						i : 0;
				};

				var leaseTotal = api
					.column(10)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				var paidAmount = api
					.column(11)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				var balanceAmount = api
					.column(12)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				// Update footer by showing the total with the reference of the column index 
				$(api.column(0).footer()).html('Total');
				$(api.column(10).footer()).empty().append(formatNumber(parseFloat(leaseTotal).toFixed(2)));
				$(api.column(11).footer()).empty().append(formatNumber(parseFloat(paidAmount).toFixed(2)));
				$(api.column(12).footer()).empty().append(formatNumber(parseFloat(balanceAmount).toFixed(2)));
			},
		});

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
		var fileName = "Receivalbes_Report.";
		XLSX.writeFile(file, fileName + type);
	}
	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>