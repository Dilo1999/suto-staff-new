<?php
if (!defined("direct")) {
	die("Sorry");
} ?>

<div class="large-12 columns">
	<h4>CASH VERIFICATIONS</h4>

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

	<form action="" method="post" id="verifyForm" onsubmit="return validateVerifyForm();">
		<div class='large-12 columns' id="info-box"></div>
		<input type="hidden" id="paymentArray" name="paymentArray" value="" />

		<hr>
		<div class="large-12 columns">
			<label for="">Deposit & Verify Date:</label>
			<input type="text" class="date" id="referenceDate" name="referenceDate">
		</div>

		<div class="large-12 columns">
			<label for="">Deposit Account:</label>
			<select id="depositAccountId" name="depositAccountId">
				<?php

				$accountQuery = "SELECT * FROM deposit_accounts ORDER BY depositaccount_Name ASC";
				$accountSql = $db->prepare($accountQuery);
				$accountSql->execute();
				$accountRows = $accountSql->fetchAll(PDO::FETCH_ASSOC);

				echo "<option value='' selected>--- Select Account ---</option>";
				foreach ($accountRows as $accountRows) {
					echo "<option value='{$accountRows['depositaccount_Id']}'>{$accountRows['depositaccount_Name']}</option>";
				}
				?>
			</select>

			<button type="submit" name="verify" class="button success radius" style="margin-top: 13px; padding: 10px;">
				Vefify Sum [<span id="lbl_totalSum">0.00</span>]
			</button>
		</div>
	</form>
	<hr>

	<?php
	if (isset($_POST['search'])) {
	?>
		<table id="example" class="display nowrap" style="width:100%;">
			<thead>
				<tr>
					<td>#</td>
					<td>Receipt #</td>
					<td>Paid Date</td>
					<td>Location</td>
					<td>Type</td>
					<td>Mode</td>
					<td>Product</td>
					<td>Customer</td>
					<td>Taken by</td>
					<td>Verification</td>
					<td>Price</td>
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
					WHERE DATE(paymas.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND paymas.isVerified=:isVerified AND paymas.method IN ('cash', 'waveoff', 'refund')
					ORDER by paymas.payment_date DESC";

					$paySql = $db->prepare($payQuery);
					$paySql->execute(array(
						':from_date' => $_POST['from_date'],
						':to_date' => $_POST['to_date'],
						':isVerified' => $_POST['isVerified']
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
					WHERE DATE(paymas.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND paymas.agent_id=:agent_id AND paymas.isVerified=:isVerified AND paymas.method IN ('cash', 'waveoff', 'refund')
					ORDER by paymas.payment_date DESC";

					$paySql = $db->prepare($payQuery);
					$paySql->execute(array(
						':from_date' => $_POST['from_date'],
						':to_date' => $_POST['to_date'],
						':agent_id' => $_POST['agent_id'],
						':isVerified' => $_POST['isVerified']
					));

					$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
				}

				foreach ($payRows as $payRows) {
					echo "<tr>";
					if ($payRows['isVerified'] == 'no') {
						echo "<td><input type='checkbox' style='margin-bottom: 0px;' id='{$payRows['paymaster_id']}' value='{$payRows['amount']}'></td>";
					} else {
						echo "<td><i class='fa fa-check' aria-hidden='true'></i></td>";
					}

					echo "<td>R-" . $payRows['paymaster_id'] . "</td>";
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

					if ($payRows['isVerified'] == 'yes') {
						echo "<td>Vefified by {$payRows['verifiedBy']} on " . date('Y-m-d H:i:s', strtotime($payRows['verifiedDate'])) . "</td>";
					} else {
						echo "<td>Pending</td>";
					}
					echo "<td style='text-align:right;'>" . number_format($payRows['amount'], 2) . "</td>";
					echo "</tr>";
				}
				?>
			</tbody>
		</table>
		<hr>
	<?php
	}

	if (isset($_POST['verify'])) {

		$depositAccountId = ($_POST['depositAccountId']);
		$referenceDate = ($_POST['referenceDate']);
		$obj = json_decode($_POST['paymentArray']);
		foreach ($obj as $key => $paymasterId) {

			$updateSql = $db->prepare("UPDATE payment_master SET isVerified=:isVerified, verifiedBy=:verifiedBy, verifiedDate=:verifiedDate, depositAccountId=:depositAccountId	WHERE id =:paymasterId LIMIT 1");
			$updateSql->execute(array(
				':isVerified' => 'yes',
				':verifiedBy' => $_SESSION['staffname'],
				':verifiedDate' => $referenceDate,
				':depositAccountId' => $depositAccountId,
				':paymasterId' => $paymasterId
			));
		}

		echo "<div class='alert-box succes'>Payments Verified Successfully</div>";
		echo "<script>window.history.go(-2);</script>";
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
	var lbl_totalSum = 0;
	var paymentArray = new Array();

	if (window.history.replaceState) {
		window.history.replaceState(null, null, window.location.href);
	}

	$(document).ready(function() {
		$('#verifyForm').hide();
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
		$('*[name=referenceDate]').appendDtpicker({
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

	function validateVerifyForm() {
		var referenceDate = $("#referenceDate").val();
		var paymentArray = $("#paymentArray").val();
		var depositAccountId = $("#depositAccountId").val();

		if (referenceDate == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select deposit date & verify date...!</span>");
			return false;
		} else if (paymentArray == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select payments to verify...!</span>");
			return false;
		} else if (depositAccountId == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select deposit account...!</span>");
			return false;
		} else {
			return true;
		}
	}

	$("input[type='checkbox']").change(function(e) {
		if ($(this).is(":checked")) { //If the checkbox is checked			
			lbl_totalSum += parseFloat($(this).val());
			paymentArray.push($(this).attr('id'))
		} else {
			lbl_totalSum -= parseFloat($(this).val());
			const index = paymentArray.indexOf($(this).attr('id'));
			paymentArray.splice(index, 1);
		}
		$("#lbl_totalSum").text(formatNumber(lbl_totalSum.toFixed(2)));
		$('#paymentArray').val(JSON.stringify(paymentArray));

		if (paymentArray.length > 0) {
			$('#verifyForm').show();
		} else {
			$('#verifyForm').hide();
		}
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
			var fileName = "Cash_Verification_Pending.";
			XLSX.writeFile(file, fileName + type);

		} else {
			var fileName = "Cash_Verification_Verified.";
			XLSX.writeFile(file, fileName + type);
		}
	}

	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>