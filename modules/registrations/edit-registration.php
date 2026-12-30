<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Edit Registration:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existRegQuery = "SELECT * FROM registrations WHERE registration_id=:id LIMIT 1";
		$existRegSql = $db->prepare($existRegQuery);
		$existRegSql->execute(array(':id' => $_GET['id']));
		$existRegRowCount = $existRegSql->rowCount();

		if ($existRegRowCount == 0) {
			echo "<div class='alert-box alert'>Registration Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				$product_id = ($_POST['product_id']);

				$submitted_date = date('Y-m-d H:i:s');
				$paid_date = date('Y-m-d H:i:s');
				$collected_date = date('Y-m-d H:i:s');

				$amount = ($_POST['amount']);
				$status = ($_POST['status']);
				$reference = ($_POST['reference']);
				$registration_number = ($_POST['registration_number']);
				$remarks = ($_POST['remarks']);

				try {

					$sql = $db->prepare("UPDATE registrations SET amount=:amount, submitted_date=:submitted_date, paid_date=:paid_date, collected_date=:collected_date, status=:status, reference=:reference, registration_number=:registration_number, remarks=:remarks WHERE registration_id=:registration_id LIMIT 1");

					if ($status == 'drafted') {
						$sql->execute(array(
							':amount' => $amount,
							':submitted_date' => NULL,
							':paid_date' => NULL,
							':collected_date' => NULL,
							':status' => $status,
							':reference' => NULL,
							':registration_number' => NULL,
							':remarks' => $remarks,
							':registration_id' => $_GET['id']
						));

						$updateProductSql = $db->prepare("UPDATE products SET registration_number=:registration_number WHERE id=:product_id LIMIT 1");
						$updateProductSql->execute(array(
							':registration_number' => NULL,
							':product_id' => $product_id
						));

						echo "<div class='alert-box succes'>Update Successful</div>";
						echo "<script>window.location='" . $siteurl . "/staff/view-registration';</script>";
					}
					if ($status == 'submitted') {
						$sql->execute(array(
							':amount' => $amount,
							':submitted_date' => $submitted_date,
							':paid_date' => NULL,
							':collected_date' => NULL,
							':status' => $status,
							':reference' => $reference,
							':registration_number' => NULL,
							':remarks' => $remarks,
							':registration_id' => $_GET['id']
						));

						$updateProductSql = $db->prepare("UPDATE products SET registration_number=:registration_number WHERE id=:product_id LIMIT 1");
						$updateProductSql->execute(array(
							':registration_number' => NULL,
							':product_id' => $product_id
						));

						echo "<div class='alert-box succes'>Update Successful</div>";
						echo "<script>window.location='" . $siteurl . "/staff/view-registration';</script>";
					}
					if ($status == 'paid') {
						$sql->execute(array(
							':amount' => $amount,
							':submitted_date' => $submitted_date,
							':paid_date' => $paid_date,
							':collected_date' => NULL,
							':status' => $status,
							':reference' => $reference,
							':registration_number' => NULL,
							':remarks' => $remarks,
							':registration_id' => $_GET['id']
						));

						$updateProductSql = $db->prepare("UPDATE products SET registration_number=:registration_number WHERE id=:product_id LIMIT 1");
						$updateProductSql->execute(array(
							':registration_number' => NULL,
							':product_id' => $product_id
						));

						echo "<div class='alert-box succes'>Update Successful</div>";
						echo "<script>window.location='" . $siteurl . "/staff/view-registration';</script>";
					}
					if ($status == 'collected') {

						$checkDupQuery = "SELECT * FROM products WHERE registration_number=:registration_number LIMIT 1";
						$checkDupSql = $db->prepare($checkDupQuery);
						$checkDupSql->execute(array(':registration_number' => $registration_number));
						$checkDupCount = $checkDupSql->rowCount();
						if ($checkDupCount > 0) {
							echo "<div class='alert-box alert'>Reg # : {$registration_number} already exist in system...!</div>";
						} else {
							$sql->execute(array(
								':amount' => $amount,
								':submitted_date' => $submitted_date,
								':paid_date' => $paid_date,
								':collected_date' => $collected_date,
								':status' => $status,
								':reference' => $reference,
								':registration_number' => $registration_number,
								':remarks' => $remarks,
								':registration_id' => $_GET['id']
							));

							$updateProductSql = $db->prepare("UPDATE products SET registration_number=:registration_number WHERE id=:product_id LIMIT 1");
							$updateProductSql->execute(array(
								':registration_number' => $registration_number,
								':product_id' => $product_id
							));

							echo "<div class='alert-box succes'>Update Successful</div>";
							echo "<script>window.location='" . $siteurl . "/staff/view-registration';</script>";
						}
					}
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existRegRows = $existRegSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existRegRows as $existRegRows) {
	?>

				<form name="myForm" action="" method="post" onsubmit="return validateForm();">
					<input type="hidden" name="product_id" value="<?php echo $existRegRows['product_id']; ?>">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							$productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
							$productSql = $db->prepare($productQuery);
							$productSql->execute(array(':product_id' => $existRegRows['product_id']));
							$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($productRows as $productRows) {
								echo "Model : " . $productRows['name'] . "<br><br>";
								echo "Engine # : " . $productRows['engine_no'] . "<br><br>";
								echo "Frame # : " . $productRows['frame_no'] . "<br><br>";
								echo "Color : " . $productRows['color'] . "";
							}
							?>
						</div>
					</div>


					<div class="rows">
						<div class="large-6 panel columns">
							<label for="">Status:</label>
							<select name="status" id="status">
								<option value="drafted" <?php if ($existRegRows['status'] == "drafted") {
															echo "selected";
														} ?>>Drafted</option>
								<option value="submitted" <?php if ($existRegRows['status'] == "submitted") {
																echo "selected";
															} ?>>Submitted</option>
								<option value="paid" <?php if ($existRegRows['status'] == "paid") {
															echo "selected";
														} ?>>Paid</option>
								<option value="collected" <?php if ($existRegRows['status'] == "collected") {
																echo "selected";
															} ?>>Collected</option>
								<option value="dispatched" <?php if ($existRegRows['status'] == "dispatched") {
																echo "selected";
															} ?>>Dispatched</option>
							</select>
						</div>
						<div class="large-6 panel columns">
							<label for="">Amount:</label>
							<input type="text" name="amount" id="amount" value="<?php echo $existRegRows['amount']; ?>">
						</div>
					</div>

					<div class="rows">
						<div class="large-12 panel columns" id="subDate_Div" style="display:none;">
							<label for="">Reference:</label>
							<input type="text" name="reference" id="reference" value="<?php echo $existRegRows['reference']; ?>">
						</div>
						<div class="large-12 panel columns" id="colDate_Div" style="display:none;">
							<label for="">Registration # (AA0A-C-0001 | AA0A-P-0001):</label>
							<input type="text" name="registration_number" id="registration_number" oninput="this.value = this.value.toUpperCase()" value="<?php echo $existRegRows['registration_number']; ?>">
						</div>
					</div>

					<div class="large-12 panel columns">
						<label for="">Remarks:</label>
						<textarea name="remarks" id="remarks" rows="4" cols="50"><?php echo $existRegRows['remarks']; ?></textarea>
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

<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
	$(document).ready(function() {
		$('#registration_number').mask('AA0A-A0000');

		switch (document.getElementById("status").value) {
			case 'drafted':
				$("#colDate_Div").hide();
				$("#subDate_Div").hide();
				break;
			case 'submitted':
				$("#colDate_Div").hide();
				$("#subDate_Div").show();
				break;
			case 'paid':
				$("#colDate_Div").hide();
				break;
			case 'collected':
				$("#colDate_Div").show();
				$("#subDate_Div").show();
				break;
			case 'dispatched':
				$("#colDate_Div").show();
				$("#subDate_Div").show();
				break;
		}



		$('*[name=submitted_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
		$('*[name=paid_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
		$('*[name=collected_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
	});

	$("#status").on('change', function() {
		$("#colDate_Div").hide();
		switch ($(this).val()) {
			case 'drafted':
				$("#colDate_Div").hide();
				$("#subDate_Div").hide();
				break;
			case 'submitted':
				$("#colDate_Div").hide();
				$("#subDate_Div").show();
				break;
			case 'paid':
				$("#colDate_Div").hide();
				break;
			case 'collected':
				$("#colDate_Div").show();
				$("#subDate_Div").show();
				break;
			case 'dispatched':
				$("#colDate_Div").show();
				$("#subDate_Div").show();
				break;
		}
	});

	function validateForm() {
		if (document.getElementById("amount") = "") {
			alert("Amount cannot be null...!");
			$('amount').focus();
			return false;
		}
		if (document.getElementById("status") == "submitted" && document.getElementById("reference") == "") {
			alert("Reference cannot be null");
			$('reference').focus();
			return false;
		}
		if (document.getElementById("status") == "collected" && document.getElementById("registration_number") == "") {
			alert("Reg # cannot be null");
			$('registration_number').focus();
			return false;
		}
		return true;
	}
</script>