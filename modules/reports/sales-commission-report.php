<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>SALES DATA FOR COMMISSION</h5>

	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">From Date:</label>
			<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d H:i:s'); ?>">

			<label for="">To Date:</label>
			<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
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

			<label for="">Sale Type:</label>
			<select name="sale_type" id="sale_type">
				<option value="all" selected>All Types</option>
				<option value="fullcash">FullCash</option>
				<option value="installment">Installment</option>
			</select>
		</div>

		<div class="large-2 columns">
			<button name="submit" class="button small warning" type="submit">Generate</button>
			<button type="button" class="button small success" id="export_button">Export</button>
		</div>

	</form>
	<?php

	if (isset($_POST['submit'])) {

		echo "<div class='large-12 columns'>";
		echo "<table class='display' style='width:100%; text-transform: capitalize;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<td>Date</td>		
			<td>Team</td>	
			<td>Referrel</td>	
      		<td>Customer</td>				
			<td>Product</td>   
			<td>Condition</td>   
			<td>Type</td>	   
			<td>Sale-Type</td>		
			
			<td>Dis-Date</td>	
			<td>Rel-Date</td>	
			
			<td>Duration</td>   			
			<td>Sale Price</td>
			<td>Discount</td>
			<td>Amount</td>
			<td>Deal Amount</td>
			<td>Deal Balance</td>
			<td>Payment Type</td>
			<td>Paid</td> 
			<td>Remark1</td>		
			<td>Remark2</td>		
			<td>Remark3</td>
			<td>Remark4</td>		
			<td>Remark5</td>
			
			</tr></thead><tbody>";

		$queryRows = [];
		if ($_POST['agent_id'] == 'all' && $_POST['sale_type'] == 'all') {

			$query = "SELECT pay.payment_date, pay.user, pay.type as paymenty_type,
			mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, mem.type, mem.sale_type, mem.dispatched_date, mem.released_date,
			mem.installment_duration, mem.financial_charge, mem.sale_price as price, mem.max_discount, (mem.sale_price - mem.max_discount) as amount,
			pro.id as product_id, pro.name as modelName, pro.engine_no, pro.conditions, SUM(pay.amount) as paidAmount,
			(SELECT COALESCE(SUM(amount),0) FROM payments WHERE user = mem.id AND type IN ('first','additionaladvance','bookingfee')) as advancePaid,
			(SELECT balance FROM installments WHERE user = mem.id ORDER BY id DESC LIMIT 1) as dealBalance,
			
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 0,1) as remark1,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 1,1) as remark2,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 2,1) as remark3,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 3,1) as remark4,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 4,1) as remark5
			
			FROM payments as pay
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			WHERE pay.type IN ('first','cash','bookingfee') AND DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date)		
			GROUP BY pay.user
			ORDER by pay.payment_date DESC";

			$querySql = $db->prepare($query);
			$querySql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
			$queryRows = $querySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] != 'all' && $_POST['sale_type'] == 'all') {

			$query = "SELECT pay.payment_date, pay.user, pay.type as paymenty_type,
			mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, mem.type, mem.sale_type, mem.dispatched_date, mem.released_date,
			mem.installment_duration, mem.financial_charge, mem.sale_price as price, mem.max_discount, (mem.sale_price - mem.max_discount) as amount,
			pro.id as product_id, pro.name as modelName, pro.engine_no, pro.conditions, SUM(pay.amount) as paidAmount,
			(SELECT COALESCE(SUM(amount),0) FROM payments WHERE user = mem.id AND type IN ('first','additionaladvance','bookingfee')) as advancePaid,
			(SELECT balance FROM installments WHERE user = mem.id ORDER BY id DESC LIMIT 1) as dealBalance,
			
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 0,1) as remark1,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 1,1) as remark2,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 2,1) as remark3,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 3,1) as remark4,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 4,1) as remark5
		
			FROM payments as pay
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			WHERE pay.type IN ('first','cash','bookingfee') AND DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.agent_id=:agent_id	 		
			GROUP BY pay.user
			ORDER by pay.payment_date DESC";


			$querySql = $db->prepare($query);
			$querySql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id']));
			$queryRows = $querySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['sale_type'] != 'all') {

			$query = "SELECT pay.payment_date, pay.user, pay.type as paymenty_type,
			mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, mem.type, mem.sale_type, mem.dispatched_date, mem.released_date,
			mem.installment_duration, mem.financial_charge, mem.sale_price as price, mem.max_discount, (mem.sale_price - mem.max_discount) as amount,
			pro.id as product_id, pro.name as modelName, pro.engine_no, pro.conditions, SUM(pay.amount) as paidAmount,
			(SELECT COALESCE(SUM(amount),0) FROM payments WHERE user = mem.id AND type IN ('first','additionaladvance','bookingfee')) as advancePaid,
			(SELECT balance FROM installments WHERE user = mem.id ORDER BY id DESC LIMIT 1) as dealBalance,
			
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 0,1) as remark1,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 1,1) as remark2,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 2,1) as remark3,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 3,1) as remark4,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 4,1) as remark5
			
			FROM payments as pay
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			WHERE pay.type IN ('first','cash','bookingfee') AND DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.sale_type=:sale_type	 		
			GROUP BY pay.user
			ORDER by pay.payment_date DESC";


			$querySql = $db->prepare($query);
			$querySql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':sale_type' => $_POST['sale_type']));
			$queryRows = $querySql->fetchAll(PDO::FETCH_ASSOC);
		} else {

			$query = "SELECT pay.payment_date, pay.user, pay.type as paymenty_type,
			mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, mem.type, mem.sale_type, mem.dispatched_date, mem.released_date,
			mem.installment_duration, mem.financial_charge, mem.sale_price as price, mem.max_discount, (mem.sale_price - mem.max_discount) as amount,
			pro.id as product_id, pro.name as modelName, pro.engine_no, pro.conditions, SUM(pay.amount) as paidAmount,
			(SELECT COALESCE(SUM(amount),0) FROM payments WHERE user = mem.id AND type IN ('first','additionaladvance','bookingfee')) as advancePaid,
			(SELECT balance FROM installments WHERE user = mem.id ORDER BY id DESC LIMIT 1) as dealBalance,
			
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 0,1) as remark1,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 1,1) as remark2,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 2,1) as remark3,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 3,1) as remark4,
			(SELECT CONCAT(DATE_FORMAT(created_date, '%M %d %Y'),' | ', remarks, ' | ', created_by) remarks FROM remarks WHERE member_id = mem.id LIMIT 4,1) as remark5
			
			FROM payments as pay
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			WHERE pay.type IN ('first','cash','bookingfee') AND DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.sale_type=:sale_type AND mem.agent_id=:agent_id	 		
			GROUP BY pay.user
			ORDER by pay.payment_date DESC";

			$querySql = $db->prepare($query);
			$querySql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id'], ':sale_type' => $_POST['sale_type']));
			$queryRows = $querySql->fetchAll(PDO::FETCH_ASSOC);
		}

		foreach ($queryRows as $queryRows) {
			echo "<tr>";
			echo "<td>" . date('Y-m-d H:i:s', strtotime($queryRows['payment_date'])) . "</td>";
			echo "<td>" . $queryRows['team_name'] . "</td>";
			echo "<td>" . $queryRows['staff_referral'] . "</td>";
			echo "<td style='color: blue;'>{$queryRows['fullname']} - {$queryRows['id_no']}</td>";

			if (empty($queryRows['member_product_id'])) {
				echo "<td style='color: red;'>NO PRODUCT ASSIGNED YET</td>";
				echo "<td style='color: red;'></td>";
			} else {
				echo "<td style='color: blue;'>{$queryRows['modelName']} ({$queryRows['engine_no']})</td>";
				echo "<td style='color: blue;'>{$queryRows['conditions']}</td>";
			}
		
			echo "<td>" . $queryRows['type'] . "</td>";
			echo "<td>" . $queryRows['sale_type'] . "</td>";
			
			if (empty($queryRows['dispatched_date'])) {
			    echo "<td style='color:red;'>Pending</td>";
			} else {
			    echo "<td>" . date('Y-m-d', strtotime($queryRows['dispatched_date'])) . "</td>";
			}
			
			if (empty($queryRows['released_date'])) {
			    echo "<td style='color:red;'>Pending</td>";
			} else {
			    echo "<td>" . date('Y-m-d', strtotime($queryRows['released_date'])) . "</td>";
			}

			echo "<td style='text-align:right;'>" . number_format($queryRows['installment_duration'], 0) . "</td>";

			echo "<td style='text-align:right;'>" . number_format($queryRows['price'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($queryRows['max_discount'], 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($queryRows['amount'], 2) . "</td>";

			if ($queryRows['sale_type'] === 'installment') {
				$principle = (float) $queryRows['price'] - ((float) $queryRows['max_discount'] + (float) $queryRows['advancePaid']);
				$duration = (int) $queryRows['installment_duration'];
				$rate = ($queryRows['financial_charge'] === 'yes') ? 0.025 : 0;
				$dealAmount = (($principle * $rate) * $duration) + $principle;
				$dealBalance = is_null($queryRows['dealBalance']) ? $dealAmount : (float) $queryRows['dealBalance'];
			} else {
				$dealAmount = (float) $queryRows['amount'];
				$dealBalance = 0.00;
			}
			echo "<td style='text-align:right;'>" . number_format($dealAmount, 2) . "</td>";
			echo "<td style='text-align:right;'>" . number_format($dealBalance, 2) . "</td>";

			echo "<td style='color:red;'>" . $queryRows['paymenty_type'] . "</td>";
			echo "<td style='text-align:right;'>" . number_format($queryRows['paidAmount'], 2) . "</td>";
			
		    echo "<td>{$queryRows['remark1']}</td>";
			echo "<td>{$queryRows['remark2']}</td>";
			echo "<td>{$queryRows['remark3']}</td>";
			echo "<td>{$queryRows['remark4']}</td>";
			echo "<td>{$queryRows['remark5']}</td>";
			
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
		<th></th>
		<th style='text-align: right;'></th>
		<th></th>
		<th></th>
		<th></th>
		<th></th>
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
			],
			footerCallback: function(row, data, start, end, display) {
				var api = this.api(),
					data;
				var amountTotal = 0;

				// converting to interger to find total
				var intVal = function(i) {
					return typeof i === 'string' ?
						i.replace(/[\$,]/g, '') * 1 :
						typeof i === 'number' ?
						i : 0;
				};

				var amountTotal = api
					.column(17)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				var dealAmountTotal = api
					.column(14)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				var dealBalanceTotal = api
					.column(15)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				// Update footer by showing the total with the reference of the column index
				$(api.column(0).footer()).html('Total');
				$(api.column(14).footer()).empty().append(formatNumber(parseFloat(dealAmountTotal).toFixed(2)));
				$(api.column(15).footer()).empty().append(formatNumber(parseFloat(dealBalanceTotal).toFixed(2)));
				$(api.column(17).footer()).empty().append(formatNumber(parseFloat(amountTotal).toFixed(2)));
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
		var fileName = "SALES_DATA_FOR_COMMISSION";
		XLSX.writeFile(file, fileName + type);
	}

	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>