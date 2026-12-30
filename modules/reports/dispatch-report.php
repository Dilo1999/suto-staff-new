<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>DISPATCH REPORT</h5>
	<div class="large-12 panel columns">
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
				<label for="">Release Status:</label>
				<select name="release_status" id="release_status">
					<option value="all" selected>All Status</option>
					<option value="no">Penidng</option>
					<option value="yes">Released</option>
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
		echo "<table class='display' style='width:100%; text-transform: capitalize;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<th>Location</th>		
		<td>Booke On:</td>		
		<td>Product:</td>
		<th>Customer:</th>
		<td>Reg #:</td>				
		<td>Status:</td>	
		<td>Dis. Created On:</td>
		<td>Dis. Created By:</td>
		<td>Release On:</td>
		<td>Release By:</td>	
		</tr></thead>";

		$dispatchRows = [];
		if ($_POST['agent_id'] == 'all' && $_POST['release_status'] == 'all') {

			$dispatchQuery = "SELECT mem.id as member_id, mem.status, pro.id as product_id, mem.booked_date, pro.name as model, pro.engine_no, pro.color, pro.registration_number, mem.id_no, mem.fullname, mem.contact_no, mem.type, mem.staff_referral, loc.name as location, proloc.name as productLocation, mem.dispatched, dispatched_by.fullname as dispatched_by, mem.dispatched_date, mem.released, released_by.fullname as released_by, mem.released_date 
			FROM members as mem 
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id 
			LEFT JOIN locations as loc on mem.agent_id = loc.id 
			LEFT JOIN locations as proloc on pro.agent_id = proloc.id 
			LEFT JOIN sales_staff as dispatched_by on mem.dispatched_by = dispatched_by.id
			LEFT JOIN sales_staff as released_by on mem.released_by = released_by.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date AND mem.status IN ('agreement_signed', 'approved', 'sold')
			ORDER BY mem.booked_date DESC";

			$dispatchSql = $db->prepare($dispatchQuery);
			$dispatchSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
			$dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['release_status'] != 'all') {

			$dispatchQuery = "SELECT mem.id as member_id, mem.status, pro.id as product_id, mem.booked_date, pro.name as model, pro.engine_no, pro.color, pro.registration_number, mem.id_no, mem.fullname, mem.contact_no, mem.type, mem.staff_referral, loc.name as location, proloc.name as productLocation, mem.dispatched, dispatched_by.fullname as dispatched_by, mem.dispatched_date, mem.released, released_by.fullname as released_by, mem.released_date 
			FROM members as mem 
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id 
			LEFT JOIN locations as loc on mem.agent_id = loc.id 
			LEFT JOIN locations as proloc on pro.agent_id = proloc.id 
			LEFT JOIN sales_staff as dispatched_by on mem.dispatched_by = dispatched_by.id
			LEFT JOIN sales_staff as released_by on mem.released_by = released_by.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date AND mem.status IN ('agreement_signed', 'approved', 'sold') AND mem.released=:release_status
			ORDER BY mem.booked_date DESC";

			$dispatchSql = $db->prepare($dispatchQuery);
			$dispatchSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':release_status' => $_POST['release_status']));
			$dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] != 'all' && $_POST['release_status'] == 'all') {

			$dispatchQuery = "SELECT mem.id as member_id, mem.status, pro.id as product_id, mem.booked_date, pro.name as model, pro.engine_no, pro.color, pro.registration_number, mem.id_no, mem.fullname, mem.contact_no, mem.type, mem.staff_referral, loc.name as location, proloc.name as productLocation, mem.dispatched, dispatched_by.fullname as dispatched_by, mem.dispatched_date, mem.released, released_by.fullname as released_by, mem.released_date 
			FROM members as mem 
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id 
			LEFT JOIN locations as loc on mem.agent_id = loc.id 
			LEFT JOIN locations as proloc on pro.agent_id = proloc.id 
			LEFT JOIN sales_staff as dispatched_by on mem.dispatched_by = dispatched_by.id
			LEFT JOIN sales_staff as released_by on mem.released_by = released_by.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date AND mem.status IN ('agreement_signed', 'approved', 'sold') AND mem.agent_id=:agent_id
			ORDER BY mem.booked_date DESC";

			$dispatchSql = $db->prepare($dispatchQuery);
			$dispatchSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id']));
			$dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);
		} else {

			$dispatchQuery = "SELECT mem.id as member_id, mem.status, pro.id as product_id, mem.booked_date, pro.name as model, pro.engine_no, pro.color, pro.registration_number, mem.id_no, mem.fullname, mem.contact_no, mem.type, mem.staff_referral, loc.name as location, proloc.name as productLocation, mem.dispatched, dispatched_by.fullname as dispatched_by, mem.dispatched_date, mem.released, released_by.fullname as released_by, mem.released_date 
			FROM members as mem 
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id 
			LEFT JOIN locations as loc on mem.agent_id = loc.id 
			LEFT JOIN locations as proloc on pro.agent_id = proloc.id 
			LEFT JOIN sales_staff as dispatched_by on mem.dispatched_by = dispatched_by.id
			LEFT JOIN sales_staff as released_by on mem.released_by = released_by.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date AND mem.status IN ('agreement_signed', 'approved', 'sold') AND mem.agent_id=:agent_id AND mem.released=:release_status
			ORDER BY mem.booked_date DESC";

			$dispatchSql = $db->prepare($dispatchQuery);
			$dispatchSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id'], ':release_status' => $_POST['release_status']));
			$dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);
		}

		foreach ($dispatchRows as $dispatchRows) {
			echo "<tr>";
			echo "<td>{$dispatchRows['location']}</td>";
			echo "<td>" . date('Y-m-d H:i:s', strtotime($dispatchRows['booked_date'])) . "</td>";

			echo "<td style='color: blue;'>{$dispatchRows['model']} - {$dispatchRows['engine_no']} - {$dispatchRows['color']}</td>";
			echo "<td style='color: blue;'>{$dispatchRows['fullname']} - {$dispatchRows['id_no']}</td>";

			echo "<td>{$dispatchRows['registration_number']}</td>";

			echo "<td><span class='radius primary label' style='text-transform: uppercase;'>{$dispatchRows['status']}</span></td>";

			if ($dispatchRows['dispatched'] == 'yes') {
				echo "<td>{$dispatchRows['dispatched_date']}</td>";
				echo "<td>{$dispatchRows['dispatched_by']}</td>";
			} else {
				echo "<td style='color: red;'>Pending</td>";
				echo "<td style='color: red;'>Pending</td>";
			}

			if ($dispatchRows['released'] == 'yes') {
				echo "<td>{$dispatchRows['released_date']}</td>";
				echo "<td>{$dispatchRows['released_by']}</td>";
			} else {
				echo "<td style='color: red;'>Pending</td>";
				echo "<td style='color: red;'>Pending</td>";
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

	$("a.payments").colorbox({
		onComplete: function() {

		}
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
		var fileName = "Dispatch_Report.";
		XLSX.writeFile(file, fileName + type);
	}
	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>