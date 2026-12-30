<?php
if (!defined("direct")) {
	die("Sorry");
} ?>

<div class="large-12 columns">
	<h4>BANK STATEMENTS
		<?php
		echo "<div style='float: right;'>
		<a href='" . $siteurl . "check-upload-status' class='tiny button radius secondary'>
		<i class='fa fa-info-circle' aria-hidden='true'></i> Check Status
		</a>
		<a href='" . $siteurl . "delete-corrupted-dates' class='tiny button radius alert' style='background: #d9534f;'>
		<i class='fa fa-exclamation-triangle' aria-hidden='true'></i> Fix Corrupted Dates
		</a>
		<a href='" . $siteurl . "add-bankstatement-bulk' class='tiny button radius success'>
		<i class='fa fa-upload' aria-hidden='true'></i> Add Bulk
		</a>
		<a href='" . $siteurl . "autoverify-bankstatement' class='tiny button radius warning'>
		<i class='fa fa-crosshairs' aria-hidden='true'></i> Auto Vefify
		</a>
		<a href='" . $siteurl . "delete-bankstatement-bulk' class='tiny button radius alert'>
		<i class='fa fa-trash' aria-hidden='true'></i> Bulk Delete
		</a>
		</div>";
		?>
	</h4>

	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">Posted From:</label>
			<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d'); ?>">
		</div>
		<div class="large-2 columns">
			<label for="">Posted To:</label>
			<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('Y-m-d'); ?>">
		</div>
		<div class="large-2 columns">
			<label for="">Verification:</label>
			<select id="is_verified" name="is_verified">
				<option value="no" selected>Pending</option>
				<option value="yes">Verified</option>
			</select>
		</div>

		<div class="large-2 columns">
			<button type="submit" class="button small primary radius" name="search" id="search" style="margin-top: 13px; padding: 10px;">Search</button>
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
					<td>Deposite Account:</td>
					<td>Created Date:</td>
					<td>Created By:</td>
					<td>Posted Date:</td>
					<td>Effective Date:</td>
					<th>Reference #:</th>
					<th>Description 1:</th>
					<th>Description 2:</th>
					<td>Is Verified</td>
					<td style='text-align:right;'>Credit Amount</td>
					<td style='text-align:right;'>
						<a class="radius success label" style="color:white" href="add-bankstatement">Add New</a>

					</td>
				</tr>
			</thead>
			<tbody>
				<?php
				$statementQuery = "SELECT ban.*, dep.depositaccount_Name 
				FROM bank_statements as ban 
				JOIN deposit_accounts as dep on ban.depositaccount_Id = dep.depositaccount_Id				
				WHERE ban.is_verified=:is_verified AND DATE(ban.posted_date) BETWEEN DATE(:from_date) AND DATE(:to_date) 
				ORDER BY ban.posted_date DESC";

				$statementSql = $db->prepare($statementQuery);
				$statementSql->execute([
					':from_date' => $_POST['from_date'],
					':to_date' => $_POST['to_date'],
					':is_verified' => $_POST['is_verified']
				]);
				$statementRows = $statementSql->fetchAll(PDO::FETCH_ASSOC);

				foreach ($statementRows as $statementRows) {
					echo "<tr>";
					echo "<td>{$statementRows["depositaccount_Name"]}</td>";
					echo "<td>" . date("Y-m-d H:i:s", strtotime($statementRows["created_Date"])) . "</td>";
					echo "<td>{$statementRows["created_By"]}</td>";

					echo "<td>" . date("Y-m-d", strtotime($statementRows["posted_date"])) . "</td>";
					echo "<td>" . date("Y-m-d", strtotime($statementRows["effective_date"])) . "</td>";
					echo "<td>{$statementRows["reference_number"]}</td>";
					echo "<td>" . date("Y-m-d", strtotime($statementRows["transaction_description_1"])) . "</td>";
					echo "<td>{$statementRows["transaction_description_2"]}</td>";

					if ($statementRows["is_verified"] == 'yes') {
						echo "<td>{$statementRows["verified_remark"]}</td>";
						echo "<td style='text-align:right;'>" .	number_format($statementRows["credit_amount"], 2) . "</td>";
						echo "<td style='text-align:right; color:lawngreen;'><i class='fa fa-check' aria-hidden='true'></i></td>";
					} else {
						echo "<td><i class='fa fa-times' aria-hidden='true'></i></td>";
						echo "<td style='text-align:right;'>" .	number_format($statementRows["credit_amount"], 2) . "</td>";
						echo "<td style='text-align:right;'>	
						<a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . "edit-bankstatement/" . $statementRows['bankstatement_Id'] . "'>Edit</a>
						<a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "delete-bankstatement/" . $statementRows['bankstatement_Id'] . "'>Delete</a>
						</td>";
					}
					echo "</tr>";
				}
				?>
			</tbody>
		</table>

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
				[-1],
				['All'],
			],
			order: [
				[0, 'desc']
			],
		});
	});

	function fnExcelReport(type) {
		var is_verified = $("#is_verified").val();
		var data = document.getElementById('example');
		var file = XLSX.utils.table_to_book(data, {
			sheet: "sheet1"
		});

		XLSX.write(file, {
			bookType: type,
			bookSST: true,
			type: 'base64'
		});

		if (is_verified == 'no') {
			var fileName = "Bank_Statement_Pending.";
			XLSX.writeFile(file, fileName + type);

		} else {
			var fileName = "Bank_Statement_Verified.";
			XLSX.writeFile(file, fileName + type);
		}
	}

	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>