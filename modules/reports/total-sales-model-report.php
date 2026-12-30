<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>TOTAL SALES MODEL REPORT</h5>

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
			<select name="sale_type" id="sale_type">
				<option value="all" selected>All Types</option>
				<option value="cash">Cash</option>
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
		echo "<table class='display' style='width:100%;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<td>Date</td>		
			<td>Location</td>	
			<td>Model</td>	
			<td>Sale Type</td>	
			<td>Count</td>		
			</tr></thead><tbody>";

		$memRows = [];
		if ($_POST['agent_id'] == 'all' && $_POST['sale_type'] == 'all') {

			$memQuery = "SELECT mem.id, mem.booked_date, loc.name as locationName, mem.type, mem.fullname, mem.id_no, modl.model_name, count(mem.id) as cycleCount						
			FROM members as mem		
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date
			GROUP by mem.model_id, mem.agent_id
			ORDER by mem.booked_date DESC, loc.name ASC";

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] != 'all' && $_POST['sale_type'] == 'all') {

			$memQuery = "SELECT mem.id, mem.booked_date, loc.name as locationName, mem.type, mem.fullname, mem.id_no, modl.model_name, count(mem.id) as cycleCount						
			FROM members as mem	
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date AND mem.agent_id=:agent_id
			GROUP by mem.model_id, mem.agent_id
			ORDER by mem.booked_date DESC, loc.name ASC";

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		} else if ($_POST['agent_id'] == 'all' && $_POST['sale_type'] != 'all') {

			$memQuery = "SELECT mem.id, mem.booked_date, loc.name as locationName, mem.type, mem.fullname, mem.id_no, modl.model_name, count(mem.id) as cycleCount						
			FROM members as mem	
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date AND mem.type=:sale_type 
			GROUP by mem.model_id, mem.agent_id
			ORDER by mem.booked_date DESC, loc.name ASC";

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':sale_type' => $_POST['sale_type']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		} else {

			$memQuery = "SELECT mem.id, mem.booked_date, loc.name as locationName, mem.type, mem.fullname, mem.id_no, modl.model_name, count(mem.id) as cycleCount						
			FROM members as mem	
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			JOIN models as modl on pro.model_id = modl.model_id
			JOIN locations as loc on mem.agent_id = loc.id
			WHERE mem.booked_date BETWEEN :from_date AND :to_date AND mem.type=:sale_type AND mem.agent_id=:agent_id 
			GROUP by mem.model_id, mem.agent_id
			ORDER by mem.booked_date DESC, loc.name ASC";

			$memSql = $db->prepare($memQuery);
			$memSql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date'], ':agent_id' => $_POST['agent_id'], ':sale_type' => $_POST['sale_type']));
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
		}

		foreach ($memRows as $memRows) {
			echo "<tr>";
			echo "<td>" . date('Y-m-d h:m', strtotime($memRows['booked_date'])) . "</td>";
			echo "<td>" . $memRows['locationName'] . "</td>";
			echo "<td>" . $memRows['model_name'] . "</td>";
			echo "<td><span class='radius primary label' style='text-transform: uppercase;'>{$memRows['type']}</span></td>";
			echo "<td style='text-align: right; color: blue; font-weight: bold;'>" . $memRows['cycleCount'] . "</td>";
			echo "</tr>";
		}
		echo "<tbody>
		<tfoot>
		<tr>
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

		$('*[name=from_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
		$('*[name=to_date]').appendDtpicker({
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
			footerCallback: function(row, data, start, end, display) {
				var api = this.api(),
					data;

				var cycleCount = 0;
				// converting to interger to find total
				var intVal = function(i) {
					return typeof i === 'string' ?
						i.replace(/[\$,]/g, '') * 1 :
						typeof i === 'number' ?
						i : 0;
				};

				var cycleCount = api
					.column(4)
					.data()
					.reduce(function(a, b) {
						return intVal(a) + intVal(b);
					}, 0);

				// Update footer by showing the total with the reference of the column index 
				$(api.column(0).footer()).html('Total');
				$(api.column(4).footer()).empty().append(formatNumber(parseFloat(cycleCount)));
			},
		});
	});

	function formatNumber(num) {
		return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
	}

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
		var fileName = "Total_Sales_Report.";
		XLSX.writeFile(file, fileName + type);
	}
	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>