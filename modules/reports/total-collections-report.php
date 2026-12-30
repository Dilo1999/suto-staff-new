<?php
header('Cache-Control: no cache');
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>TOTAL COLLECTION REPORT</h5>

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

			<label for="">Payment Method:</label>
			<select name="payment_method" id="payment_method">
				<option value="all" selected>All Modes</option>
				<option value="card">Card</option>
				<option value="cash">Cash</option>
				<option value="cheque">Cheque</option>
				<option value="banktransfer">Bank Transfer</option>
				<option value="corporate">Corporate</option>
				<option value="waveoff">Wave-Off</option>
				<option value="refund">Refund</option>
			</select>
		</div>

		<div class="large-2 columns">

			<label for="">Type:</label>
			<select name="payment_type" id="payment_type">
				<option value="all" selected>All Types</option>
				<option value="first">First</option>
				<option value="additionaladvance">Additional Advance</option>
				<option value="installment">Installment</option>
				<option value="final">Final</option>
				<option value="fine">Fine</option>
				<option value="cash">Cash</option>
				<option value="bookingfee">Booking-Fee</option>
				<option value="towcharge">Tow Charge</option>
				<option value="courtcharge">Court Charge</option>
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
		echo "<td>Paid Date</td>		
			<td>Location</td>	
			<td>Type</td>	
			<td>Mode</td>	
      		<td>Product</td>      		
      		<td>Customer</td>
			<td>Ijara Plan</td>
			<td>Pay Month</td>
			<td>Taken by</td>   	
			<td>Referral</td>   	
			<td>team</td>   
			<td>Ref. #</td>   
			<td>Ref. Date</td>   
			<td>Price</td>					
			</tr></thead><tbody>";

		$payRows = [];
		if ($_POST['agent_id'] == 'all' && $_POST['payment_method'] == 'all' && $_POST['payment_type'] == 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.type IN ('first','additionaladvance','installment','final','cash', 'bookingfee', 'towcharge', 'courtcharge')	
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] != 'all' && $_POST['payment_method'] == 'all' && $_POST['payment_type'] == 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.agent_id=:agent_id AND pay.type IN ('first','additionaladvance','installment','final','cash', 'bookingfee', 'towcharge', 'courtcharge')
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['payment_method'] != 'all' && $_POST['payment_type'] == 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.method=:payment_method AND pay.type IN ('first','additionaladvance','installment','final','cash', 'bookingfee', 'towcharge', 'courtcharge')
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':payment_method' => $_POST['payment_method']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['payment_method'] != 'all' && $_POST['payment_type'] != 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.method=:payment_method AND pay.type=:payment_type
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':payment_method' => $_POST['payment_method'], ':payment_type' => $_POST['payment_type']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] != 'all' && $_POST['payment_method'] == 'all' && $_POST['payment_type'] != 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.agent_id=:agent_id AND pay.type=:payment_type
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id'], ':payment_type' => $_POST['payment_type']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] != 'all' && $_POST['payment_method'] != 'all' && $_POST['payment_type'] == 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.agent_id=:agent_id AND pay.method=:payment_method AND pay.type IN ('first','additionaladvance','installment','final','cash', 'bookingfee', 'towcharge', 'courtcharge')
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id'], ':payment_method' => $_POST['payment_method']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['payment_method'] != 'all' && $_POST['payment_type'] != 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.method=:payment_method AND pay.type=:payment_type
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':payment_method' => $_POST['payment_method'], ':payment_type' => $_POST['payment_type']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['payment_method'] == 'all' && $_POST['payment_type'] != 'all') {

			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.type=:payment_type
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':payment_type' => $_POST['payment_type']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		} else {
			$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.referenceDate, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.staff_referral, mem.team_name, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName, plan.name as ijara_plan_name
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.agent_id=:agent_id AND pay.method=:payment_method AND pay.type=:payment_type
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id'], ':payment_method' => $_POST['payment_method'], ':payment_type' => $_POST['payment_type']));
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
		}

		foreach ($payRows as $payRows) {
			echo "<tr>";
			echo "<td>" . date('Y-m-d H:i:s', strtotime($payRows['payment_date'])) . "</td>";
			echo "<td>" . $payRows['locationName'] . "</td>";
			echo "<td style='text-transform: capitalize;'>" . $payRows['type'] . "</td>";
			echo "<td style='text-transform: capitalize;'>" . $payRows['method'] . "</td>";

			if (empty($payRows['member_product_id'])) {
				echo "<td style='color: red;'>NO PRODUCT ASSIGNED YET</td>";
			} else {
				echo "<td style='color: blue;'>{$payRows['modelName']} ({$payRows['engine_no']})</td>";
			}
			echo "<td style='color: blue;'>{$payRows['fullname']} - {$payRows['id_no']}</td>";

			if (!empty($payRows['ijara_plan_name'])) {
				echo "<td><span style='background:#f7971e; color:#1a1a1a; padding:2px 8px; border-radius:3px; font-weight:bold;'>" . htmlspecialchars($payRows['ijara_plan_name']) . "</span></td>";
			} else {
				echo "<td></td>";
			}

			if (empty($payRows['payment_of'])) {
				echo "<td></td>";
			} else {
				echo "<td>" . date('Y-M', strtotime($payRows['payment_of'])) . "</td>";
			}

			echo "<td>" . $payRows['staffName'] . "</td>";
			echo "<td>" . $payRows['staff_referral'] . "</td>";
			echo "<td>" . $payRows['team_name'] . "</td>";
			echo "<td>" . $payRows['referenceNumber'] . "</td>";
			echo "<td>" . $payRows['referenceDate'] . "</td>";

			echo "<td style='text-align:right;'>" . number_format($payRows['amount'], 2) . "</td>";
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
		<th></th>
		<th></th>
		<th></th>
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
					.column(13)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				// Update footer by showing the total with the reference of the column index
				$(api.column(0).footer()).html('Total');
				$(api.column(13).footer()).empty().append(formatNumber(parseFloat(amountTotal).toFixed(2)));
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
		var fileName = "Total_Collections_Report.";
		XLSX.writeFile(file, fileName + type);
	}

	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>