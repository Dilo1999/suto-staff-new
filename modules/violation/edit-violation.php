<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Edit Registration:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existQuery = "SELECT * FROM violation WHERE violation_id=:id LIMIT 1";
		$existSql = $db->prepare($existQuery);
		$existSql->execute(array(':id' => $_GET['id']));
		$existCount = $existSql->rowCount();

		if ($existCount == 0) {
			echo "<div class='alert-box alert'>Violation Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				$product_id = (int) $_POST['product_id'];
				$amount = ($_POST['amount']);
				$status = ($_POST['status']);
				$type = ($_POST['type']);
				$remarks = ($_POST['remarks']);
				$violation_date = ($_POST['violation_date']);
				$reference = ($_POST['reference']);

				try {

					$sql = $db->prepare("UPDATE violation SET amount=:amount, status=:status, type=:type, remarks=:remarks, violation_date=:violation_date, paid_date=:paid_date, reference=:reference WHERE violation_id=:violation_id LIMIT 1");

					if ($status == 'pending') {

						$sql->execute(array(
							':amount' => $amount,
							':status' => $status,
							':type' => $type,
							':remarks' => $remarks,
							':violation_date' => $violation_date,
							':paid_date' => NULL,
							':reference' => $reference,
							':violation_id' => $_GET['id']
						));

						echo "<div class='alert-box succes'>Update Successful</div>";
						echo "<script>window.history.go(-2);</script>";
					} else {

						$paid_date = date('Y-m-d H:i:s');

						$sql->execute(array(
							':amount' => $amount,
							':status' => $status,
							':type' => $type,
							':remarks' => $remarks,
							':violation_date' => $violation_date,
							':paid_date' => $paid_date,
							':reference' => $reference,
							':violation_id' => $_GET['id']
						));

						echo "<div class='alert-box succes'>Update Successful</div>";
						echo "<script>window.history.go(-2);</script>";
					}
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existRows = $existSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existRows as $existRows) {
	?>

				<form name="myForm" action="" method="post" onsubmit="return validateForm();">
					<input type="hidden" name="product_id" value="<?php echo $existRows['product_id']; ?>">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							$productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
							$productSql = $db->prepare($productQuery);
							$productSql->execute(array(':product_id' => $existRows['product_id']));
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

					<div class="large-12 panel columns">
						<select name="type" id="type">
							<option value="parking" <?php if ($existRows['type'] == "parking") {
														echo "selected";
													} ?>>Parking</option>
							<option value="late_fine" <?php if ($existRows['type'] == "late_fine") {
															echo "selected";
														} ?>>late Fine</option>
						</select>
					</div>

					<div class="large-12 panel columns">
						<label for="">Violation Date:</label>
						<input type="text" name="violation_date" id="violation_date" value="<?php echo $existRows['violation_date']; ?>">
					</div>
					<div class="large-12 panel columns">
						<label for="">Reference #:</label>
						<input type="text" name="reference" id="reference" value="<?php echo $existRows['reference']; ?>">
					</div>
					<div class="large-12 panel columns">
						<label for="">Amount:</label>
						<input type="text" name="amount" id="amount" value="<?php echo $existRows['amount']; ?>">
					</div>

					<div class="large-12 panel columns">
						<select name="status" id="status">
							<option value="pending" <?php if ($existRows['status'] == "pending") {
														echo "selected";
													} ?>>Pending</option>
							<option value="l_p" <?php if ($existRows['status'] == "l_p") {
													echo "selected";
												} ?>>LITUS paid to MIRA</option>
							<option value="c_p" <?php if ($existRows['status'] == "c_p") {
													echo "selected";
												} ?>>Customer paid to MIRA</option>
							<option value="c_p_l_p" <?php if ($existRows['status'] == "c_p_l_p") {
														echo "selected";
													} ?>>Customer paid, LITUS paid to MIRA</option>
							<option value="c_un_l_p" <?php if ($existRows['status'] == "c_un_l_p") {
															echo "selected";
														} ?>>Customer unpaid, LITUS paid to MIRA</option>
							<option value="c_p_l_un" <?php if ($existRows['status'] == "c_p_l_un") {
															echo "selected";
														} ?>>Customer paid, LITUS unpaid to MIRA</option>
						</select>
					</div>

					<div class="large-12 panel columns">
						<label for="">Remarks:</label>
						<textarea name="remarks" id="remarks" rows="4" cols="50"><?php echo $existRows['remarks']; ?></textarea>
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
	$(function() {

		$('*[name=from_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
		$('*[name=violation_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD hh:mm",
			maxDate: new Date()
		});
	});

	function validateForm() {
		var product_id = $("#product_id").val();
		var reference = $("#reference").val();
		var amount = $("#amount").val();
		var status = $("#status").val();
		var type = $("#type").val();
		var violation_date = $("#violation_date").val();


		if (product_id == '') {
			alert('Please select product');
			$("#product_id").focus();
			return false;
		} else if (reference == '') {
			alert('Please enter reference #');
			$("#reference").focus();
			return false;
		} else if (amount == '') {
			alert('Please enter amount');
			$("#amount").focus();
			return false;
		} else if (status == '') {
			alert('Please select status');
			$("#status").focus();
			return false;
		} else if (type == '') {
			alert('Please select type');
			$("#type").focus();
			return false;
		} else if (violation_date == '') {
			alert('Please select date');
			$("#violation_date").focus();
			return false;
		} else {
			return true;
		}
	}
</script>