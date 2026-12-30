<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>REGISTRATION REPORT</h5>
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
				<select name="registration_status" id="registration_status">
					<option value="all" selected>All Status</option>
					<option value="drafted">Drafted</option>
					<option value="submitted">Submitted</option>
					<option value="paid">Paid</option>
					<option value="collected">Collected</option>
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
	<td>Ref #:</td>	
	<td>Sumbitted On:</td>	
	<td>Paid On:</td>	
	<td>Collected On:</td>	
	<td>Amount:</td>	
	<td>Status:</td>	
	</tr></thead>";

		$regRows = [];
		if ($_POST['registration_status'] == 'all') {

			$regQuery = "SELECT reg.*, pro.id as product_id, pro.engine_no, pro.frame_no, pro.name as model, pro.color, mem.id as member_id, mem.fullname, mem.id_no, mem.contact_no 
		FROM registrations as reg
		JOIN products as pro on reg.product_id = pro.id
		JOIN members as mem on pro.id = mem.product
		WHERE reg.created_date BETWEEN :from_date AND :to_date
		ORDER BY reg.created_date DESC";

			$regSql = $db->prepare($regQuery);
			$regSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
			$regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);
		} else {
			$regQuery = "SELECT reg.*, pro.id as product_id, pro.engine_no, pro.frame_no, pro.name as model, pro.color, mem.id as member_id, mem.fullname, mem.id_no, mem.contact_no 
		FROM registrations as reg
		JOIN products as pro on reg.product_id = pro.id
		JOIN members as mem on pro.id = mem.product
		WHERE reg.created_date BETWEEN :from_date AND :to_date AND reg.status=:registration_status
		ORDER BY reg.created_date DESC";
			$regSql = $db->prepare($regQuery);
			$regSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':registration_status' => $_POST['registration_status']));
			$regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);
		}


		foreach ($regRows as $regRows) {
			echo "<tr>";
			echo "<td>" . $regRows['created_date'] . "</td>";
			echo "<td>" . $regRows['created_by'] . "</td>";
			echo "<td style='color: blue;'>{$regRows['model']} - {$regRows['engine_no']} - {$regRows['color']}</td>";
			echo "<td style='color: blue;'>{$regRows['fullname']} - {$regRows['id_no']}({$regRows['contact_no']})</td>";
			echo "<td>" . $regRows['registration_number'] . "</td>";
			echo "<td>" . $regRows['reference'] . "</td>";
			echo "<td style='color:blue;'>" . $regRows['submitted_date'] . "</td>";
			echo "<td style='color:blue;'>" . $regRows['paid_date'] . "</td>";
			echo "<td style='color:blue;'>" . $regRows['collected_date'] . "</td>";
			echo "<td style='text-align:right;'>" . number_format($regRows['amount'], 2) . "</td>";

			if ($regRows['status'] == 'dispatched') {
				echo "<td><span class='radius alert label'>Dispatched</span></td>";
			} else if ($regRows['status'] == 'collected') {
				echo "<td><span class='radius success label'>Collected</span></td>";
			} else if ($regRows['status'] == 'paid') {
				echo "<td><span class='radius success label'>Paid</span></td>";
			} else if ($regRows['status'] == 'submitted') {
				echo "<td><span class='radius black label'>Submitted</span></td>";
			} else {
				echo "<td><span class='radius black label'>Drafted</span></td>";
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
		var fileName = "Registration_Report.";
		XLSX.writeFile(file, fileName + type);
	}
	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>