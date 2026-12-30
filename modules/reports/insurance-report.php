<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>INSURANCE REPORT</h5>
	<div class="large-12 panel columns">
		<form action="" method="post">
			<div class="large-2 columns">
				<label for="">From Date:</label>
				<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('y-m-d'); ?>">
				<label for="">To Date:</label>
				<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('y-m-d'); ?>">
			</div>
			<div class="large-2 columns">
				<label for="">Status:</label>
				<select name="sticker_status" id="sticker_status">
					<option value="all" selected>All Status</option>
					<option value="active">Active</option>
					<option value="expired">Expired</option>
					<option value="deativated">Deativated</option>
				</select>
				<br>
				<label for="">Status:</label>
				<select name="sticker_type" id="sticker_type">
					<option value="all" selected>All types</option>
					<option value="new">New</option>
					<option value="renewal">Renewal</option>
				</select>
			</div>
			<div class="large-2 columns">
				<button name="submit" class="button small warning" type="submit">Generate</button>
				<button type="button" class="button small success" id="export_button">Export</button>
			</div>

		</form>
	</div>

	<?php
	if (isset($_POST['submit'])) {

		echo "<div class='large-12 columns'>";
		echo "<table class='display' style='width:100%;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<td>Created:</td>
	<td>Created By:</td>
	<td>Product:</td>
	<td>Customer:</td>
	<td>Reg #:</td>
	<td>From:</td>
	<td>To:</td>
	<td>Countdown:</td>
	<td>Amount:</td>
	<td>Type:</td>
	<td>Status:</td>
	</tr></thead>";

		$insuranceRows = [];
		if ($_POST['sticker_status'] == 'all' && $_POST['sticker_type'] == 'all') {
			$insuranceQuery = "SELECT insurance.*, pro.*, pro.id as product_id, pro.name as model, pro.color, mem.*  
		FROM insurance, 
		(select * from members group by product) as mem, 
		(select * from products group by id) as pro
		WHERE product_id = mem.product AND product_id = pro.id AND insurance.created_date BETWEEN :from_date AND :to_date
		ORDER BY created_date DESC";

			$insuranceSql = $db->prepare($insuranceQuery);
			$insuranceSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
			$insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['sticker_status'] == 'all' && $_POST['sticker_type'] != 'all') {
			$insuranceQuery = "SELECT insurance.*, pro.*, pro.id as product_id, pro.name as model, pro.color, mem.*  
		FROM insurance, 
		(select * from members group by product) as mem, 
		(select * from products group by id) as pro
		WHERE product_id = mem.product AND product_id = pro.id AND insurance.created_date BETWEEN :from_date AND :to_date AND insurance.sticker_type=:sticker_type
		ORDER BY created_date DESC";

			$insuranceSql = $db->prepare($insuranceQuery);
			$insuranceSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':sticker_type' => $_POST['sticker_type']));
			$insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['sticker_status'] != 'all' && $_POST['sticker_type'] == 'all') {
			$insuranceQuery = "SELECT insurance.*, pro.*, pro.id as product_id, pro.name as model, pro.color, mem.*  
		FROM insurance, 
		(select * from members group by product) as mem, 
		(select * from products group by id) as pro
		WHERE product_id = mem.product AND product_id = pro.id AND insurance.created_date BETWEEN :from_date AND :to_date AND insurance.sticker_status=:sticker_status
		ORDER BY created_date DESC";

			$insuranceSql = $db->prepare($insuranceQuery);
			$insuranceSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':sticker_status' => $_POST['sticker_status']));
			$insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
		} else {
			$insuranceQuery = "SELECT insurance.*, pro.*, pro.id as product_id, pro.name as model, pro.color, mem.*  
		FROM insurance, 
		(select * from members group by product) as mem, 
		(select * from products group by id) as pro
		WHERE product_id = mem.product AND product_id = pro.id AND insurance.created_date BETWEEN :from_date AND :to_date AND insurance.sticker_status=:sticker_status AND insurance.sticker_type=:sticker_type
		ORDER BY created_date DESC";

			$insuranceSql = $db->prepare($insuranceQuery);
			$insuranceSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':sticker_status' => $_POST['sticker_status'], ':sticker_type' => $_POST['sticker_type']));
			$insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
		}

		foreach ($insuranceRows as $insuranceRows) {
			echo "<tr>";
			echo "<td>" . $insuranceRows['created_date'] . "</td>";
			echo "<td>" . $insuranceRows['created_by'] . "</td>";
			echo "<td style='color: blue;'>{$insuranceRows['model']} - {$insuranceRows['engine_no']} - {$insuranceRows['color']}</td>";
			echo "<td style='color: blue;'>{$insuranceRows['fullname']} - {$insuranceRows['id_no']}({$insuranceRows['contact_no']})</td>";

			echo "<td><span class='radius primary label'>" . $insuranceRows['registration_number'] . "</span></td>";
			echo "<td style='color:blue;'>" . $insuranceRows['from_date'] . "</td>";
			echo "<td style='color:blue;'>" . $insuranceRows['to_date'] . "</td>";

			$toDate = new DateTime($insuranceRows['to_date']);
			$nowDate = new DateTime();
			$difDays = (array) date_diff($toDate, $nowDate);
			echo "<td>" . $difDays['days'] . "</td>";

			echo "<td>" . $insuranceRows['fee_amount'] . "</td>";
			if ($insuranceRows['sticker_type'] == 'new') {
				echo "<td><span class='radius success label'>New</span></td>";
			} else {
				echo "<td><span class='radius alert label'>Renewal</span></td>";
			}

			if ($insuranceRows['sticker_status'] == 'active') {
				echo "<td><span class='radius success label'>Active</span></td>";
			} else if ($insuranceRows['sticker_status'] == 'expired') {
				echo "<td><span class='radius alert label'>Expired</span></td>";
			} else {
				echo "<td><span class='radius black label'>Deativated</span></td>";
			}
			echo "</tr>";
		}
		echo "</table>";
		echo "</div>";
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
			lengthMenu: [
				[-1],
				['All'],
			]
		});
	});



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
		var fileName = "Insurance_Report.";
		XLSX.writeFile(file, fileName + type);
	}
	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>