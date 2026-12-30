<?php
if (!defined("direct")) {
	die("Sorry");
} ?>
<style>
	label {
		display: inline-block;
		text-align: right;
	}

	.rightAlign {
		text-align: right;
	}

	table tr {
		background-color: white !important;
	}

	table thead tr td {
		color: black !important;
		font-weight: bold;
	}

	table tfoot tr th {
		color: black !important;
		font-weight: bold;
	}
</style>

<div class="row">

	<h3>ADD DENOMINATION:</h3>
	<?php
	$location_Name = "";
	$system_Cash = 0;
	$system_BankCard = 0;
	$system_BankTransfer = 0;
	$system_Cheque = 0;
	$system_Corporate = 0;
	$system_Waveoff = 0;
	$system_Refund = 0;
	$system_Total = 0;
	$today = date('Y-m-d');

	$locQuery = "SELECT * FROM locations WHERE id=:location_id LIMIT 1";
	$locSql = $db->prepare($locQuery);
	$locSql->execute(array(':location_id' => $_SESSION["agent_id"]));
	$locRows = $locSql->fetchAll(PDO::FETCH_ASSOC);
	foreach ($locRows as $locRows) {
		$location_Name = $locRows['name'];
	}

	$payQuery = "SELECT * FROM payments WHERE DATE(payment_date)=DATE(:filterDate) AND agent_id=:agent_id";
	$paySql = $db->prepare($payQuery);
	$paySql->execute(array(':filterDate' => $today, ':agent_id' => $_SESSION["agent_id"]));
	$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);

	foreach ($payRows as $payRows) {

		if ($payRows['method'] == 'cash') {
			$system_Cash += (float) $payRows['amount'];
		} else if ($payRows['method'] == 'card') {
			$system_BankCard += (float) $payRows['amount'];
		} else if ($payRows['method'] == 'banktransfer') {
			$system_BankTransfer += (float) $payRows['amount'];
		} else if ($payRows['method'] == 'cheque') {
			$system_Cheque += (float) $payRows['amount'];
		} else if ($payRows['method'] == 'corporate') {
			$system_Corporate += (float) $payRows['amount'];
		} else if ($payRows['method'] == 'waveoff') {
			$system_Waveoff += (float) $payRows['amount'];
		} else {
			$system_Refund += (float) $payRows['amount'];
		}
		$system_Total += (float) $payRows['amount'];
	}

	if ($system_Total > 0) {

		if (isset($_POST["submit"])) {

			$input_1000 = (float) $_POST["input_1000"];
			$input_500 = (float) $_POST["input_500"];
			$input_100 = (float) $_POST["input_100"];
			$input_50 = (float) $_POST["input_50"];
			$input_20 = (float) $_POST["input_20"];
			$input_10 = (float) $_POST["input_10"];
			$input_5 = (float) $_POST["input_5"];
			$input_2 = (float) $_POST["input_2"];
			$input_1 = (float) $_POST["input_1"];
			$input_coins = (float) $_POST["input_coins"];

			$input_denominationCash = (float) ($_POST['input_denominationCash']);
			$input_denominationBankCard = (float) ($_POST['input_denominationBankCard']);
			$input_denominationCheque = (float) ($_POST['input_denominationCheque']);
			$input_denominationBankTransfer = (float) ($_POST['input_denominationBankTransfer']);
			$input_denominationCorporate = (float) ($_POST['input_denominationCorporate']);
			$input_denominationWaveOff = (float) ($_POST['input_denominationWaveOff']);
			$input_denominationRefund = (float) ($_POST['input_denominationRefund']);

			$input_totalAmount = (float) ($_POST['input_totalAmount']);
			$input_systemAmount = (float) ($_POST['input_systemAmount']);
			$input_differenceAmount = (float) ($_POST['input_differenceAmount']);

			$remarks = $_POST["remarks"];
			$created_By = $_SESSION['staffname'];

			$location_Id = $_POST["location_Id"];
			$denomination_date = $_POST["denomination_date"] . " " . date('H:i:s', time());

			try {

				$checkQuery = "SELECT * FROM denominations WHERE DATE(denomination_Date)=DATE(:denomination_Date) AND location_Id=:location_Id LIMIT 1";
				$checkSql = $db->prepare($checkQuery);
				$checkSql->execute(array(':denomination_Date' => $denomination_date, ':location_Id' => $location_Id));
				$checkCount = $checkSql->rowCount();
				if ($checkCount > 0) {
					echo "<div class='alert-box alert'>Denomination already exist for this date ({$denomination_date}) and location ({$location_Name})</div>";
				} else {

					$denoQuery = "INSERT INTO denominations(denomination_Date, location_Id, note_1000, note_500, note_100, note_50, note_20, note_10, note_5, note_2, note_1, note_Coins, cash_Transaction, bankcard_Transaction, banktrasfer_Transaction, cheque_Transaction, corporate_Transaction, waveoff_Transaction, refund_Transaction, total_Amount, system_Amount, difference_Amount, remarks, created_By) 
					VALUES (:denomination_Date, :location_Id, :note_1000, :note_500, :note_100, :note_50, :note_20, :note_10, :note_5, :note_2, :note_1, :note_Coins, :cash_Transaction, :bankcard_Transaction, :banktrasfer_Transaction, :cheque_Transaction, :corporate_Transaction, :waveoff_Transaction, :refund_Transaction, :total_Amount, :system_Amount, :difference_Amount, :remarks, :created_By)";
					$denoSql = $db->prepare($denoQuery);
					$denoSql->execute(array(
						':denomination_Date' => $denomination_date,
						':location_Id' => $location_Id,

						':note_1000' => $input_1000,
						':note_500' => $input_500,
						':note_100' => $input_100,
						':note_50' => $input_50,
						':note_20' => $input_20,
						':note_10' => $input_10,
						':note_5' => $input_5,
						':note_2' => $input_2,
						':note_1' => $input_1,
						':note_Coins' => $input_coins,

						':cash_Transaction' => $input_denominationCash,
						':bankcard_Transaction' => $input_denominationBankCard,
						':banktrasfer_Transaction' => $input_denominationBankTransfer,
						':cheque_Transaction' => $input_denominationCheque,
						':corporate_Transaction' => $input_denominationCorporate,
						':waveoff_Transaction' => $input_denominationWaveOff,
						':refund_Transaction' => $input_denominationRefund,

						':total_Amount' => $input_totalAmount,
						':system_Amount' => $input_systemAmount,
						':difference_Amount' => $input_differenceAmount,

						':remarks' => $remarks,
						':created_By' => $_SESSION['staffname'],
					));
					echo "<div class='alert-box success'>Denomination added successfully...!</div>";


					$updatePay = $db->prepare("UPDATE payment_master SET isSettled=true WHERE DATE(payment_date)=DATE(:filterDate) AND agent_id=:agent_id LIMIT 1");
					$updatePay->execute([':filterDate' => $today, ':agent_id' => $_SESSION["agent_id"]]);
					echo "<div class='alert-box success'>Payment updated as setteled...!</div>";

					echo "<script>window.location='" . $siteurl . "/staff/view-denomination';</script>";
				}
			} catch (PDOException $e) {
				echo "<div class='alert-box alert'>" . $e . "</div>";
			}
		}
	} else {
		echo "<div class='alert-box alert'>No collections found...!</div>";
	}
	?>

	<form name="myForm" action="" method="post" onsubmit="return validateForm();">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 columns panel">

			<div class="large-4 columns">

				<fieldset style="width: 100%; height: 685px;">
					<legend>CASH PAYMENTS</legend>
					<hr>
					<table style="width: 100%;" id="tblDenomination">
						<tr class='rightAlign'>
							<td>1000 x : </td>
							<td><input type="text" name="input_1000" id="input_1000" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_1000');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_1000">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>500 x : </td>
							<td><input type="text" name="input_500" id="input_500" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_500');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_500">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>100 x : </td>
							<td><input type="text" name="input_100" id="input_100" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_100');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_100">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>50 x : </td>
							<td><input type="text" name="input_50" id="input_50" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_50');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_50">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>20 x : </td>
							<td><input type="text" name="input_20" id="input_20" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_20');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_20">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>10 x : </td>
							<td><input type="text" name="input_10" id="input_10" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_10');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_10">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>5 x : </td>
							<td><input type="text" name="input_5" id="input_5" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_5');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_5">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>2 x : </td>
							<td><input type="text" name="input_2" id="input_2" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_2');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_2">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>1 x : </td>
							<td><input type="text" name="input_1" id="input_1" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_1');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_1">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>Coins x : </td>
							<td><input type="text" name="input_coins" id="input_coins" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_coins');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_coins">0.00</label></td>
						</tr>
					</table>
				</fieldset>

			</div>

			<div class="large-4 columns">

				<fieldset style="width: 100%;">
					<legend>OTHER PAYMENTS</legend>
					<hr>
					<table style="width: 100%;">
						<tr class='rightAlign'>
							<td>Bank Card x : </td>
							<td><input type="text" name="input_bankcard" id="input_bankcard" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_bankcard');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_bankcard">0.00</label></td>
						</tr>
						<tr class='rightAlign'>
							<td>Cheque x : </td>
							<td><input type="text" name="input_cheque" id="input_cheque" style='margin-bottom: 0px; text-align: right;' onkeyup="print('input_cheque');"></td>
							<td> = <label style="margin-bottom: 0px;font-weight: 500;" id="lbl_cheque">0.00</label></td>
						</tr>
					</table>
				</fieldset>

				<fieldset style="width: 100%; height:485px;">
					<legend>SYSTEM/DENOMINATION COMPARISONS</legend>
					<hr>
					<table style="width: 100%;">
						<tr class='rightAlign'>
							<td></td>
							<td>System</td>
							<td>Denomination</span></td>
						</tr>
						<tr class='rightAlign'>
							<td>Cash x : </td>
							<td>
								<input type="text" name="input_systemCash" id="input_systemCash" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
							<td>
								<input type="text" name="input_denominationCash" id="input_denominationCash" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>BankCard x : </td>
							<td>
								<input type="text" name="input_systemBankCard" id="input_systemBankCard" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
							<td>
								<input type="text" name="input_denominationBankCard" id="input_denominationBankCard" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>Cheque x : </td>
							<td>
								<input type="text" name="input_systemCheque" id="input_systemCheque" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
							<td>
								<input type="text" name="input_denominationCheque" id="input_denominationCheque" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>BankTrasfer x : </td>
							<td>
								<input type="text" name="input_systemBankTransfer" id="input_systemBankTransfer" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
							<td>
								<input type="text" name="input_denominationBankTransfer" id="input_denominationBankTransfer" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>Corporate x : </td>
							<td>
								<input type="text" name="input_systemCorporate" id="input_systemCorporate" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
							<td>
								<input type="text" name="input_denominationCorporate" id="input_denominationCorporate" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>Wave-Off x : </td>
							<td>
								<input type="text" name="input_systemWaveoff" id="input_systemWaveoff" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
							<td>
								<input type="text" name="input_denominationWaveOff" id="input_denominationWaveOff" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>Refund x : </td>
							<td>
								<input type="text" name="input_systemRefund" id="input_systemRefund" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
							<td>
								<input type="text" name="input_denominationRefund" id="input_denominationRefund" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
					</table>
				</fieldset>

			</div>

			<div class="large-4 columns">
				<fieldset style="width: 100%;">
					<legend>SHORT/EXCESS COMPARISONS</legend>
					<hr>
					<table style="width: 100%;">
						<tr class='rightAlign'>
							<td>Total Payments x : </td>
							<td>
								<input type="text" name="input_totalAmount" id="input_totalAmount" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>System Payments x : </td>
							<td>
								<input type="text" name="input_systemAmount" id="input_systemAmount" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>Short/Excess x : </td>
							<td>
								<input type="text" name="input_differenceAmount" id="input_differenceAmount" style='margin-bottom: 0px; text-align: right;' readonly>
							</td>
						</tr>
					</table>
				</fieldset>

				<fieldset style="width: 100%; height: 440px;">
					<legend>AUTHORIZATION</legend>
					<hr>
					<table style="width: 100%;">
						<tr class='rightAlign'>
							<td>Date x : </td>
							<td>
								<input type="text" style="margin: 0px;" id="denomination_date" name="denomination_date" value="<?php echo $today; ?>">
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>Location x : </td>
							<td>
								<select id="location_Id" name="location_Id">
									<?php

									if (preg_match("/root/", $_SESSION['user_level'])) {

										$locQuery = "SELECT * FROM locations ORDER by name ASC";
										$locSql = $db->prepare($locQuery);
										$locSql->execute();
										$locRows = $locSql->fetchAll(PDO::FETCH_ASSOC);

										foreach ($locRows as $locRows) {
											if ($locRows['id'] == $_SESSION['agent_id']) {
												echo "<option value='{$locRows['id']}' selected>{$locRows['name']}</option>";
											} else {
												echo "<option value='{$locRows['id']}'>{$locRows['name']}</option>";
											}
										}
									} else {

										$locQuery = "SELECT * FROM locations WHERE id=:location_id ORDER by name ASC";
										$locSql = $db->prepare($locQuery);
										$locSql->execute(array(':location_id' => $_SESSION['agent_id']));
										$locRows = $locSql->fetchAll(PDO::FETCH_ASSOC);

										foreach ($locRows as $locRows) {
											if ($locRows['id'] == $_SESSION['agent_id']) {
												echo "<option value='{$locRows['id']}' selected>{$locRows['name']}</option>";
											} else {
												echo "<option value='{$locRows['id']}'>{$locRows['name']}</option>";
											}
										}
									}
									?>
								</select>
							</td>
						</tr>
						<tr class='rightAlign'>
							<td>Remarks : </td>
							<td><textarea name="remarks" id="remarks" rows="2" style='margin-bottom: 0px; text-align: right;'></textarea></td>
						</tr>
					</table>


					<hr>
					<div class="large-12 columns">
						<div class="alert-box alert radius">
							Note : Everyday sharp 11.45 am, all payments should be settled and denomination shold be enterd to the system.
							If there is any pending payments, settele those with next day collection.
						</div>
						<div class="alert-box primart radius">
							I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct.
						</div>

						<button type="submit" class="button small warning" name="submit">Submit</button>
						<button type="button" class="button small success" id="export_button">Print</button>
					</div>
				</fieldset>


			</div>


		</div>
	</form>
	<hr>
	<div class="large-12 columns">
		<h4>COLLECTIONS FOR TODAY [<span id="lbl_totalSum" style="color:red;">0.00</span>]</h4>
		<table id="example" class="display nowrap" style="width:100%;">
			<thead>
				<tr>
					<td>#</td>
					<td>Paid Date</td>
					<td>Location</td>
					<td>Type</td>
					<td>Mode</td>
					<td>Product</td>
					<td>Customer</td>
					<td>Pay Month</td>
					<td>Taken by</td>
					<td>Price</td>
				</tr>
			</thead>
			<tbody>
				<?php

				$payQuery = "SELECT pay.id as paymaster_id, pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.payment_of, mempro.member_product_id, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			WHERE DATE(pay.payment_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND pay.agent_id=:agent_id	
			ORDER by pay.payment_date DESC";

				$paySql = $db->prepare($payQuery);
				$paySql->execute(array(':from_date' => $today, ':to_date' => $today, ':agent_id' => $_SESSION["agent_id"]));
				$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);

				foreach ($payRows as $payRows) {
					echo "<tr>";
					echo "<td><input type='checkbox' style='margin-bottom: 0px;' id='{$payRows['paymaster_id']}' value='{$payRows['amount']}'></td>";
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

					if (empty($payRows['payment_of'])) {
						echo "<td></td>";
					} else {
						echo "<td>" . date('Y-M', strtotime($payRows['payment_of'])) . "</td>";
					}

					echo "<td>" . $payRows['staffName'] . "</td>";
					echo "<td style='text-align:right;'>" . number_format($payRows['amount'], 2) . "</td>";
					echo "</tr>";
				}
				?>
			</tbody>
		</table>
		<hr>
	</div>


</div>

<script src=" <?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />


<script type="text/javascript">
	var lbl_totalSum = 0;

	$(document).ready(function() {

		$('*[name=denomination_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});

		//FLOAT MASK//
		$('#input_1000').mask("###0", {
			reverse: true
		});
		$('#input_500').mask("###0", {
			reverse: true
		});
		$('#input_100').mask("###0", {
			reverse: true
		});
		$('#input_50').mask("###0", {
			reverse: true
		});
		$('#input_20').mask("###0", {
			reverse: true
		});
		$('#input_10').mask("###0", {
			reverse: true
		});
		$('#input_5').mask("###0", {
			reverse: true
		});
		$('#input_2').mask("###0", {
			reverse: true
		});
		$('#input_1').mask("###0", {
			reverse: true
		});
		$('#input_coins').mask("###0", {
			reverse: true
		});


		//DECIMAL MASK//
		$('#input_bankcard').mask("###0.00", {
			reverse: true
		});
		$('#input_cheque').mask("###0.00", {
			reverse: true
		});
		$('#input_denominationCash').mask("###0.00", {
			reverse: true
		});
		$('#input_denominationBankCard').mask("###0.00", {
			reverse: true
		});
		$('#input_denominationCheque').mask("###0.00", {
			reverse: true
		});
		$('#input_denominationBankTransfer').mask("###0.00", {
			reverse: true
		});
		$('#input_denominationCorporate').mask("###0.00", {
			reverse: true
		});
		$('#input_denominationWaveOff').mask("###0.00", {
			reverse: true
		});
		$('#input_denominationRefund').mask("###0.00", {
			reverse: true
		});
		$('#input_totalAmount').mask("###0.00", {
			reverse: true
		});
		$('#input_systemAmount').mask("###0.00", {
			reverse: true
		});
		$('#input_differenceAmount').mask("###0.00", {
			reverse: true
		});

		var system_Cash = parseInt("<?php echo $system_Cash; ?>");
		$("#input_systemCash").val(system_Cash);

		var system_BankCard = parseInt("<?php echo $system_BankCard; ?>");
		$("#input_systemBankCard").val(system_BankCard);

		var system_Cheque = parseInt("<?php echo $system_Cheque; ?>");
		$("#input_systemCheque").val(system_Cheque);

		var system_BankTransfer = parseInt("<?php echo $system_BankTransfer; ?>");
		$("#input_systemBankTransfer").val(system_BankTransfer);
		$("#input_denominationBankTransfer").val(system_BankTransfer);

		var system_Corporate = parseInt("<?php echo $system_Corporate; ?>");
		$("#input_systemCorporate").val(system_Corporate);
		$("#input_denominationCorporate").val(system_Corporate);

		var system_Waveoff = parseInt("<?php echo $system_Waveoff; ?>");
		$("#input_systemWaveoff").val(system_Waveoff);
		$("#input_denominationWaveoff").val(system_Waveoff);

		var system_Refund = parseInt("<?php echo $system_Refund; ?>");
		$("#input_systemRefund").val(system_Refund);
		$("#input_denominationRefund").val(system_Refund);

		var system_Total = parseInt("<?php echo $system_Total; ?>");
		$("#input_systemAmount").val(system_Total);

		sumDenomination();

		$('#example').DataTable({
			lengthChange: false,
			responsive: true,
			searching: false,
			scrollX: false,
			paging: false,
			ordering: false,
			info: false,
			lengthMenu: [
				[-1],
				['All'],
			],
			order: [
				[1, 'desc']
			]
		});
	});

	$("input[type='checkbox']").change(function(e) {
		if ($(this).is(":checked")) { //If the checkbox is checked			
			lbl_totalSum += parseFloat($(this).val());
		} else {
			lbl_totalSum -= parseFloat($(this).val());
		}
		$("#lbl_totalSum").text(formatNumber(lbl_totalSum));
	});

	function formatNumber(num) {
		return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
	}

	function print(idAttr) {
		if (!idAttr) {
			return;
		}
		var inputNumber = $('#' + idAttr).val();
		if (!inputNumber) {
			inputNumber = 0;
		}

		var notesName = idAttr.split('_')[1];
		if (notesName == "coins") {
			inputNumber = parseInt(inputNumber);
			var coinsAmount = '0.' + inputNumber;
			$("#lbl_" + notesName).text(coinsAmount);
			sumDenomination();
		} else if (notesName == "bankcard" || notesName == "cheque") {
			inputNumber = parseInt(inputNumber);
			$("#lbl_" + notesName).text(formatNumber(inputNumber.toFixed(2)));
			sumDenomination();
		} else {
			inputNumber = parseInt(inputNumber);
			var lblAmount = inputNumber * parseInt(notesName);
			$("#lbl_" + notesName).text(formatNumber(lblAmount.toFixed(2)));
			sumDenomination();
		}
	}

	function sumDenomination() {
		var total_Amount = 0;
		var denominationCashTotal = 0;
		var denominationBankCardTotal = 0;
		var denominationChequeTotal = 0;

		$("#tblDenomination tbody tr label").each(function() {
			if ($(this).text()) {
				denominationCashTotal += parseFloat($(this).text().replace(",", ""));
			}
		});

		total_Amount += denominationCashTotal;
		$("#input_denominationCash").val(denominationCashTotal);

		denominationBankCardTotal += parseFloat($("#lbl_bankcard").text().replace(",", ""));
		total_Amount += denominationBankCardTotal;
		$("#input_denominationBankCard").val(denominationBankCardTotal);

		denominationChequeTotal += parseFloat($("#lbl_cheque").text().replace(",", ""));
		total_Amount += denominationChequeTotal;
		$("#input_denominationCheque").val(denominationChequeTotal);

		var system_BankTransfer = parseFloat($("#input_systemBankTransfer").val().replace(",", ""));
		total_Amount += system_BankTransfer;

		var system_Corporate = parseFloat($("#input_systemCorporate").val().replace(",", ""));
		total_Amount += system_Corporate;

		var system_Waveoff = parseFloat($("#input_systemWaveoff").val().replace(",", ""));
		total_Amount += system_Waveoff;

		var system_Refund = parseFloat($("#input_systemRefund").val().replace(",", ""));
		total_Amount += system_Refund;

		$("#input_totalAmount").val(total_Amount);

		var system_Amount = parseFloat($("#input_systemAmount").val().replace(",", ""));

		var system_Difference_Amount = system_Amount - total_Amount;
		$("#input_differenceAmount").val(system_Difference_Amount);
	}

	function formatNumber(num) {
		return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
	}

	function validateForm() {
		return true;
	}
</script>