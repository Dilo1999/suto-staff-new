<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>TOTAL SALES REPORT</h5>

	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">From Date:</label>
			<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('y-m-d'); ?>">
			<label for="">To Date:</label>
			<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('y-m-d'); ?>">
		</div>
		<div class="large-2 columns">
			<label for="">Location:</label>
			<select id="agent_id" name="agent_id">
				<option value="all" selected>All Showrooms</option>
				<?php
				$sql2 = "SELECT * FROM locations ORDER by id asc";
				$q2 = $db->prepare($sql2);
				$q2->execute();
				$rows2 = $q2->fetchAll(PDO::FETCH_ASSOC);
				foreach ($rows2 as $row2) {
					echo "<option value='{$row2['id']}'>{$row2['name']}</option>";
				}
				?>
			</select>
			<br>
			<label for="">Type:</label>
			<select name="type" id="type">
				<option value="all" selected>All Types</option>
				<option value="normal">Normal</option>
				<option value="corporate">Corporate</option>
				<option value="exchange">Exchange</option>
				<option value="foc">Free-Of-Charge</option>
				<option value="tr">Temporay Release</option>
			</select>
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
			<td>Location</td>	
			<td>Type</td>
			<td>Sub-Type</td>				
      		<td>Product</td>    
      		<td>Engine #</td>
      		<td>Customer</td>	
			<td>Taken by</td>   
			<td>Team</td>	
			<td>Referral</td>	
			<td>Duration</td>
			<td>Price</td>
			<td>Max. Discount</td>		
			<td>Spec. Discount</td>		
			<td>Amount</td>			
			<td>Paid</td>
			<td>Balance</td>	
			<td>Status</td>				
			</tr></thead><tbody>";

		$memRows = [];
		if ($_POST['agent_id'] == 'all' && $_POST['type'] == 'all') {

			$memQuery = "SELECT mem.id, mempro.member_product_id, mem.booked_date, loc.name as locationName, mem.type, mem.sale_type, mem.status, mem.fullname, mem.id_no, pro.id as product_id, pro.name as modelName, pro.engine_no, pro.color, pro.registration_number, staff.fullname as staffName, mem.team_name, mem.staff_referral, mem.installment_duration,
			@sale_price := mem.sale_price as sale_price, 
			@max_discount := mem.max_discount as max_discount,		
			@special_discount := mem.special_discount as special_discount,	
			@subtotal := (@sale_price - (@max_discount + @special_discount)) as principle,
			@paidAmount := sum(pay.amount) as paidAmount,
			@balanceAmount := (@subtotal - @paidAmount) as balanceAmount			
			FROM members as mem
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			JOIN sales_staff as staff on mem.registered_by = staff.id
			LEFT JOIN payments as pay on mem.id = pay.user AND pay.type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
			WHERE DATE(mem.booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.status IN('pending', 'booked', 'approved', 'agreement_signed', 'sold')
            GROUP BY mem.id
			ORDER by mem.booked_date DESC";

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] != 'all' && $_POST['type'] == 'all') {

            $memQuery = "SELECT mem.id, mempro.member_product_id, mem.booked_date, loc.name as locationName, mem.type, mem.sale_type, mem.status, mem.fullname, mem.id_no, pro.id as product_id, pro.name as modelName, pro.engine_no, pro.color, pro.registration_number, staff.fullname as staffName, mem.team_name, mem.staff_referral, mem.installment_duration,
			@sale_price := mem.sale_price as sale_price, 
			@max_discount := mem.max_discount as max_discount,		
			@special_discount := mem.special_discount as special_discount,	
			@subtotal := (@sale_price - (@max_discount + @special_discount)) as principle,
			@paidAmount := sum(pay.amount) as paidAmount,
			@balanceAmount := (@subtotal - @paidAmount) as balanceAmount			
			FROM members as mem
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			JOIN sales_staff as staff on mem.registered_by = staff.id
			LEFT JOIN payments as pay on mem.id = pay.user AND pay.type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
			WHERE mem.agent_id=:agent_id AND DATE(mem.booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.status IN('pending', 'booked', 'approved', 'agreement_signed', 'sold')
            GROUP BY mem.id
			ORDER by mem.booked_date DESC";
		

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':agent_id' => $_POST['agent_id'], ':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['type'] != 'all') {

            $memQuery = "SELECT mem.id, mempro.member_product_id, mem.booked_date, loc.name as locationName, mem.type, mem.sale_type, mem.status, mem.fullname, mem.id_no, pro.id as product_id, pro.name as modelName, pro.engine_no, pro.color, pro.registration_number, staff.fullname as staffName, mem.team_name, mem.staff_referral, mem.installment_duration,
			@sale_price := mem.sale_price as sale_price, 
			@max_discount := mem.max_discount as max_discount,		
			@special_discount := mem.special_discount as special_discount,	
			@subtotal := (@sale_price - (@max_discount + @special_discount)) as principle,
			@paidAmount := sum(pay.amount) as paidAmount,
			@balanceAmount := (@subtotal - @paidAmount) as balanceAmount			
			FROM members as mem
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			JOIN sales_staff as staff on mem.registered_by = staff.id
			LEFT JOIN payments as pay on mem.id = pay.user AND pay.type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
			WHERE mem.type=:type AND DATE(mem.booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.status IN('pending', 'booked', 'approved', 'agreement_signed', 'sold')
            GROUP BY mem.id
			ORDER by mem.booked_date DESC";

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':type' => $_POST['type'], ':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		} else {

            $memQuery = "SELECT mem.id, mempro.member_product_id, mem.booked_date, loc.name as locationName, mem.type, mem.sale_type, mem.status, mem.fullname, mem.id_no, pro.id as product_id, pro.name as modelName, pro.engine_no, pro.color, pro.registration_number, staff.fullname as staffName, mem.team_name, mem.staff_referral, mem.installment_duration,
			@sale_price := mem.sale_price as sale_price, 
			@max_discount := mem.max_discount as max_discount,		
			@special_discount := mem.special_discount as special_discount,	
			@subtotal := (@sale_price - (@max_discount + @special_discount)) as principle,
			@paidAmount := sum(pay.amount) as paidAmount,
			@balanceAmount := (@subtotal - @paidAmount) as balanceAmount			
			FROM members as mem
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			JOIN sales_staff as staff on mem.registered_by = staff.id
			LEFT JOIN payments as pay on mem.id = pay.user AND pay.type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
			WHERE mem.agent_id=:agent_id AND mem.type=:type AND DATE(mem.booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.status IN('pending', 'booked', 'approved', 'agreement_signed', 'sold')
            GROUP BY mem.id
			ORDER by mem.booked_date DESC";

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':agent_id' => $_POST['agent_id'], ':type' => $_POST['type'], ':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		}

		foreach ($memRows as $memRows) {
			echo "<tr>";
			echo "<td>" . date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) . "</td>";
			echo "<td>" . $memRows['locationName'] . "</td>";
			echo "<td>" . $memRows['type'] . "</td>";
			echo "<td>" . $memRows['sale_type'] . "</td>";

			if (empty($memRows['member_product_id'])) {
				echo "<td style='color: red;'>NO PRODUCT ASSIGNED YET</td>";
			} else {
				echo "<td style='color: blue;'>{$memRows['modelName']}</td>";
			}
			
			echo "<td style='color: blue;'>{$memRows['engine_no']}</td>";
			echo "<td style='color: blue;'>{$memRows['fullname']} - {$memRows['id_no']}</td>";
			echo "<td>" . $memRows['staffName'] . "</td>";

			echo "<td>{$memRows['team_name']}</td>";
			echo "<td>{$memRows['staff_referral']}</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['installment_duration'], 0) . "</td>";

			echo "<td style='text-align:right;'>" . number_format($memRows['sale_price'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['max_discount'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['special_discount'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['principle'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['paidAmount'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($memRows['balanceAmount'], 2) . "</td>";

			echo "<td>
			<p class='radius label' style='color:white; background-color: blue; margin-bottom:0px;'>{$memRows['status']}</p>			
			</td>";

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
		<th style='text-align: right;'></th>
		<th style='text-align: right;'></th>
		<th style='text-align: right;'></th>		
		<th style='text-align: right;'></th>	
		<th></th>	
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
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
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

				var amount = 0;
				var maxDiscount = 0;
				var specialDiscount = 0;
				var principle = 0;

				var paidAmount = 0;
				var balanceAmount = 0;

				// converting to interger to find total
				var intVal = function(i) {
					return typeof i === 'string' ?
						i.replace(/[\$,]/g, '') * 1 :
						typeof i === 'number' ?
						i : 0;
				};

				var amount = api.column(11).data().reduce(function(a, b) {
					return intVal(a) + intVal(b);
				}, 0);
				var maxDiscount = api.column(12).data().reduce(function(a, b) {
					return intVal(a) + intVal(b);
				}, 0);
				var specialDiscount = api.column(13).data().reduce(function(a, b) {
					return intVal(a) + intVal(b);
				}, 0);
				var principle = api.column(14).data().reduce(function(a, b) {
					return intVal(a) + intVal(b);
				}, 0);
				var paidAmount = api.column(15).data().reduce(function(a, b) {
					return intVal(a) + intVal(b);
				}, 0);
				var balanceAmount = api.column(16).data().reduce(function(a, b) {
					return intVal(a) + intVal(b);
				}, 0);

				// Update footer by showing the total with the reference of the column index 
				$(api.column(0).footer()).html('Total');
				$(api.column(11).footer()).empty().append(formatNumber(parseFloat(amount).toFixed(2)));
				$(api.column(12).footer()).empty().append(formatNumber(parseFloat(maxDiscount).toFixed(2)));
				$(api.column(13).footer()).empty().append(formatNumber(parseFloat(specialDiscount).toFixed(2)));
				$(api.column(14).footer()).empty().append(formatNumber(parseFloat(principle).toFixed(2)));
				$(api.column(15).footer()).empty().append(formatNumber(parseFloat(paidAmount).toFixed(2)));
				$(api.column(16).footer()).empty().append(formatNumber(parseFloat(balanceAmount).toFixed(2)));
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