<?php
if (!defined("direct")) {
	die("Sorry");
} ?>

<div class="large-12 columns">
	<h4>OTHER VERIFICATIONS</h4>

	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">From Date:</label>
			<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('y-m-d'); ?>">
		</div>
		<div class="large-2 columns">
			<label for="">To Date:</label>
			<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('y-m-d'); ?>">
		</div>
		<div class="large-2 columns">
			<label for="">Location:</label>
			<select id="agent_id" name="agent_id">
				<?php
				$locQuery = "SELECT * FROM locations ORDER by id asc";
				$locSql = $db->prepare($locQuery);
				$locSql->execute();
				$locRows = $locSql->fetchAll(PDO::FETCH_ASSOC);

				echo "<option value='0' selected>--- Select showroom ---</option>";
				echo "<option value='all'>All Showrooms</option>";
				foreach ($locRows as $locRows) {
					echo "<option value='{$locRows['id']}'>{$locRows['name']}</option>";
				}
				?>
			</select>
			<br>
		</div>
		<div class="large-2 columns">
			<label for="">Method:</label>
			<select name="method" id="method">
				<option value="banktransfer" selected>Bank Transfer</option>
				<option value="card">Card</option>
				<option value="cheque">Cheque</option>
				<option value="corporate">Corporate</option>
			</select>
		</div>
		<div class="large-2 columns">
			<label for="">Verification:</label>
			<select name="isVerified" id="isVerified">
				<option value="no" selected>Pending</option>
				<option value="yes">Verified</option>
			</select>
		</div>

		<div class="large-2 columns">
			<button type="submit" class="button small primary radius" name="search" style="margin-top: 13px; padding: 10px;">Search</button>
			<button type="button" class="button small success radius" name="export_button" id="export_button" style="margin-top: 13px; padding: 10px;">Export Data</button>
		</div>
	</form>
	<hr>

	<?php
	if (isset($_POST['search'])) {
	?>
		<table id="example" class="display nowrap" style="width:100%;">
			<thead>
				<tr>
					<td>Paid Date</td>
					<td>Location</td>
					<td>Type</td>
					<td>Mode</td>
					<td>Product</td>
					<td>Customer</td>
					<td>Taken by</td>
					<td>Ref #</td>
					<td>Ref Date</td>
					<td>Verification</td>
					<td>Price</td>
					<td>Action</td>
				</tr>
			</thead>
			<tbody>
				<?php

				$payRows = [];
				if ($_POST['agent_id'] == 'all') {
					$payQuery = "SELECT paymas.id as paymaster_id, paymas.*,
					mempro.member_product_id, 
					mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, 
					pro.id as product_id, pro.name as modelName, pro.engine_no, 
					loc.name as locationName, 
					staff.fullname as staffName			
					FROM payment_master as paymas	
					LEFT JOIN locations as loc on paymas.agent_id = loc.id
					LEFT JOIN members as mem on paymas.user = mem.id
					LEFT JOIN member_products as mempro on mem.id = mempro.member_id
					LEFT JOIN products as pro on mempro.product_id = pro.id
					LEFT JOIN sales_staff as staff on paymas.taken_by = staff.id
					WHERE DATE(paymas.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND paymas.isVerified=:isVerified AND paymas.method=:method
					ORDER by paymas.payment_date DESC";

					$paySql = $db->prepare($payQuery);
					$paySql->execute(array(
						':from_date' => $_POST['from_date'],
						':to_date' => $_POST['to_date'],
						':isVerified' => $_POST['isVerified'],
						':method' => $_POST['method']
					));

					$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
				} else {
					$payQuery = "SELECT paymas.id as paymaster_id, paymas.*,
					mempro.member_product_id, 
					mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, 
					pro.id as product_id, pro.name as modelName, pro.engine_no, 
					loc.name as locationName, 
					staff.fullname as staffName			
					FROM payment_master as paymas	
					LEFT JOIN locations as loc on paymas.agent_id = loc.id
					LEFT JOIN members as mem on paymas.user = mem.id
					LEFT JOIN member_products as mempro on mem.id = mempro.member_id
					LEFT JOIN products as pro on mempro.product_id = pro.id
					LEFT JOIN sales_staff as staff on paymas.taken_by = staff.id
					WHERE DATE(paymas.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND paymas.agent_id=:agent_id AND paymas.isVerified=:isVerified AND paymas.method=:method
					ORDER by paymas.payment_date DESC";

					$paySql = $db->prepare($payQuery);
					$paySql->execute(array(
						':from_date' => $_POST['from_date'],
						':to_date' => $_POST['to_date'],
						':agent_id' => $_POST['agent_id'],
						':isVerified' => $_POST['isVerified'],
						':method' => $_POST['method']
					));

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

					echo "<td>" . $payRows['staffName'] . "</td>";
					echo "<td>" . $payRows['referenceNumber'] . "</td>";
					echo "<td>" . date('Y-m-d H:i:s', strtotime($payRows['referenceDate'])) . "</td>";

					if ($payRows['isVerified'] == 'yes') {
						echo "<td>Vefified by {$payRows['verifiedBy']} on " . date('Y-m-d H:i:s', strtotime($payRows['verifiedDate'])) . "</td>";
					} else {
						echo "<td>Pending</td>";
					}
					echo "<td style='text-align:right;'>" . number_format($payRows['amount'], 2) . "</td>";

					if ($payRows['isVerified'] == 'yes') {
						echo "<td style='text-align:right;'></td>";
					} else {
						echo "<td style='text-align:right;'>				
						<a class='radius label' style='color:white; background-color: blue;' href='" . $siteurl . "verify-other/" . $payRows['paymaster_id'] . "'>Verify</a>					
						</td>";
					}
					echo "</tr>";
				}
				?>
			</tbody>
		</table>
		<hr>
	<?php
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
	if (window.history.replaceState) {
		window.history.replaceState(null, null, window.location.href);
	}

	$(document).ready(function() {

		$("#agent_id option:contains(" + '<?php echo "HEAD OFFICE"; ?>' + ")").attr('selected', 'selected');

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

		$('#example').DataTable({
			lengthChange: true,
			responsive: true,
			searching: true,
			scrollX: false,
			lengthMenu: [
				[50, 100, 250, -1],
				[50, 100, 250, 'All'],
			],
			order: [
				[0, 'desc']
			],
		});
	});



	function formatNumber(num) {
		return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
	}

	function fnExcelReport(type) {
		var isVerified = $("#isVerified").val();
		var data = document.getElementById('example');
		var file = XLSX.utils.table_to_book(data, {
			sheet: "sheet1"
		});

		XLSX.write(file, {
			bookType: type,
			bookSST: true,
			type: 'base64'
		});

		if (isVerified == 'no') {
			var fileName = "Other_Verification_Pending.";
			XLSX.writeFile(file, fileName + type);

		} else {
			var fileName = "Other_Verification_Verified.";
			XLSX.writeFile(file, fileName + type);
		}
	}

	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>