<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Edit Insurance:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existInsuranceQuery = "SELECT * FROM insurance WHERE insurance_id=:id LIMIT 1";
		$existInsuranceSql = $db->prepare($existInsuranceQuery);
		$existInsuranceSql->execute(array(':id' => $_GET['id']));
		$existInsuranceCount = $existInsuranceSql->rowCount();

		if ($existInsuranceCount == 0) {
			echo "<div class='alert-box alert'>Insurance Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				$from_date = ($_POST['from_date']);
				$to_date = ($_POST['to_date']);
				$fee_amount = ($_POST['fee_amount']);
				$sticker_status = ($_POST['sticker_status']);
				$sticker_type = ($_POST['sticker_type']);
				$remarks = ($_POST['remarks']);

				try {
					$sql = $db->prepare("UPDATE insurance SET from_date=:from_date, to_date=:to_date, fee_amount=:fee_amount, sticker_status=:sticker_status, sticker_type=:sticker_type, remarks=:remarks WHERE insurance_id=:insurance_id LIMIT 1");
					$sql->execute(array(
						':from_date' => $from_date,
						':to_date' => $to_date,
						':fee_amount' => $fee_amount,
						':sticker_status' => $sticker_status,
						':sticker_type' => $sticker_type,
						':remarks' => $remarks,
						':insurance_id' => $_GET['id']
					));

					echo "<div class='alert-box succes'>Update Successful</div>";
					echo "<script>window.history.go(-2);</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existInsuranceRows = $existInsuranceSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existInsuranceRows as $existInsuranceRows) {
	?>
				<form action="" method="post" onsubmit="return validateForm();">

					<div class='large-12 columns' id="info-box"></div>

					<div class='large-12 panel columns'>

						<div class="rows">
							<div class="large-6 panel columns">
								<label for="">Valid From:</label>
								<input type="text" name="from_date" id="from_date" value="<?php echo $existInsuranceRows['from_date']; ?>">
							</div>
							<div class="large-6 panel columns">
								<label for="">Valid To:</label>
								<input type="text" name="to_date" id="to_date" value="<?php echo $existInsuranceRows['to_date']; ?>">
							</div>
						</div>

						<div class="rows">
							<div class="large-4 columns">
								<label for="">Fee Amount:</label>
								<input type="number" name="fee_amount" id="fee_amount" min="0.00" max="99999999.99" value="<?php echo $existInsuranceRows['fee_amount']; ?>">
							</div>
							<div class="large-4 columns">
								<label for="">Type:</label>
								<select name="sticker_type" id="sticker_type">
									<option value="new" <?php if ($existInsuranceRows['sticker_type'] == "new") {
															echo "SELECTED";
														} ?>>New</option>
									<option value="renewal" <?php if ($existInsuranceRows['sticker_type'] == "renewal") {
																echo "SELECTED";
															} ?>>Renewal</option>
								</select>
							</div>
							<div class="large-4 columns">
								<label for="">Status:</label>
								<select name="sticker_status" id="sticker_status">
									<option value="active" <?php if ($existInsuranceRows['sticker_status'] == "active") {
																echo "SELECTED";
															} ?>>Active</option>
									<option value="expired" disabled <?php if ($existInsuranceRows['sticker_status'] == "expired") {
																			echo "SELECTED";
																		} ?>>Expired</option>
									<option value="deactivated" <?php if ($existInsuranceRows['sticker_status'] == "deactivated") {
																	echo "SELECTED";
																} ?>>Deactivated</option>
								</select>
							</div>
						</div>

						<div class="rows">
							<div class="large-12 columns">
								<label for="">Remarks:</label>
								<textarea name="remarks" id="remarks" rows="4" cols="50"><?php echo $existInsuranceRows['remarks']; ?></textarea>
							</div>
						</div>
					</div>

					<div class="rows">
						<div class="large-12 panel columns">
							<button type="submit" name="submit" class="button">Update</button>
						</div>
					</div>
				</form>
	<?php
			}
		}
	}
	?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
	$(document).ready(function() {

		$('*[name=from_date]').appendDtpicker({
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});

		$('*[name=to_date]').appendDtpicker({
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});

		$('#from_date').change(function() {
			var from_date = new Date(this.value);

			var to_date = new Date(from_date.getFullYear() + 1, from_date.getMonth(), from_date.getDate() - 1);
			$('#to_date').val(formatDate(to_date));
		});
	});

	function formatDate(date) {
		var d = new Date(date),
			month = '' + (d.getMonth() + 1),
			day = '' + d.getDate(),
			year = d.getFullYear();

		if (month.length < 2)
			month = '0' + month;
		if (day.length < 2)
			day = '0' + day;

		return [year, month, day].join('-');
	}


	function validateForm() {
		var product_id = $("#product_id").val();
		var from_date = $("#from_date").val();
		var to_date = $("#to_date").val();
		var fee_amount = $("#fee_amount").val();
		var sticker_status = $("#sticker_status").val();
		var sticker_type = $("#sticker_type").val();

		if (product_id == '') {
			alert('Please select product');
			return false;
		} else if (from_date == '') {
			alert('Please enter valid from date from');
			$("#from_date").focus();
			return false;
		} else if (to_date == '') {
			alert('Please enter valid to date from');
			$("#to_date").focus();
			return false;
		} else if (fee_amount == '') {
			alert('Please enter engine number');
			$("#fee_amount").focus();
			return false;
		} else if (sticker_status == '') {
			alert('Please enter sticker status');
			$("#sticker_status").focus();
			return false;
		} else if (sticker_type == '') {
			alert('Please enter sticker type');
			$("#sticker_type").focus();
			return false;
		} else {
			return true;
		}
	}
</script>