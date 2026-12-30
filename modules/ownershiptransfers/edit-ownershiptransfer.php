<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Edit Ownership Transfer:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existOwnQuery = "SELECT * FROM ownershiptransfer WHERE ownershiptransfer_id=:id LIMIT 1";
		$existOwnSql = $db->prepare($existOwnQuery);
		$existOwnSql->execute(array(':id' => $_GET['id']));
		$existOwnCount = $existOwnSql->rowCount();

		if ($existOwnCount == 0) {
			echo "<div class='alert-box alert'>Ownership Transfer Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				$product_id = ($_POST['product_id']);
				$submitted_date = date('Y-m-d H:i:s');
				$collected_date = date('Y-m-d H:i:s');
				$amount = ($_POST['amount']);
				$status = ($_POST['status']);
				$reference = ($_POST['reference']);
				$remarks = ($_POST['remarks']);

				try {
					if ($status == 'collected') {
						$sql->execute(array(
							':amount' => $amount,
							':submitted_date' => $submitted_date,
							':collected_date' => $collected_date,
							':status' => $status,
							':reference' => $reference,
							':remarks' => $remarks,
							':ownershiptransfer_id' => $_GET['id']
						));
					} else {
						$sql->execute(array(
							':amount' => $amount,
							':submitted_date' => $submitted_date,
							':collected_date' => NULL,
							':status' => $status,
							':reference' => $reference,
							':remarks' => $remarks,
							':ownershiptransfer_id' => $_GET['id']
						));
					}
					echo "<div class='alert-box succes'>Update Successful</div>";
					echo "<script>window.location='" . $siteurl . "/staff/view-ownershiptransfer';</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existOwnRows = $existOwnSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existOwnRows as $existOwnRows) {
	?>

				<form name="myForm" action="" method="post" onsubmit="return validateForm();">
					<input type="hidden" name="product_id" value="<?php echo $existOwnRows['product_id']; ?>">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							$productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
							$productSql = $db->prepare($productQuery);
							$productSql->execute(array(':product_id' => $existOwnRows['product_id']));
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
								<option value="drafted" <?php if ($existOwnRows['status'] == "drafted") {
															echo "selected";
														} ?>>
									Drafted</option>
								<option value="submitted" <?php if ($existOwnRows['status'] == "submitted") {
																echo "selected";
															} ?>>
									Submitted</option>
								<option value="paid" <?php if ($existOwnRows['status'] == "paid") {
															echo "selected";
														} ?>>Paid
								</option>
								<option value="collected" <?php if ($existOwnRows['status'] == "collected") {
																echo "selected";
															} ?>>
									Collected</option>
							</select>
						</div>
						<div class="large-6 panel columns">
							<label for="">Amount:</label>
							<input type="text" name="amount" id="amount" value="<?php echo $existOwnRows['amount']; ?>">
						</div>
					</div>

					<div class="rows">
						<div class="large-12 panel columns" style="display:none;">
							<label for="">Reference:</label>
							<input type="text" name="reference" id="reference" value="<?php echo $existOwnRows['reference']; ?>">
						</div>
					</div>

					<div class="large-12 panel columns">
						<label for="">Remarks:</label>
						<textarea name="remarks" id="remarks" rows="4" cols="50"><?php echo $existOwnRows['remarks']; ?></textarea>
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
	function validateForm() {
		var amount = $("#amount").val();
		if (amount == "") {
			$("#info-box").empty().addClass("info-box").html(
				"<span>Please enter amount...!</span>");
			return false;
		} else {
			return true;
		}
	}
</script>