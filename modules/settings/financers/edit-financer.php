<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Edit Financer:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existFinancerQuery = "SELECT * FROM financer WHERE financer_id=:financer_id LIMIT 1";
		$existFinancerSql = $db->prepare($existFinancerQuery);
		$existFinancerSql->execute(array(':financer_id' => $_GET['id']));
		$existFinancerCount = $existFinancerSql->rowCount();

		if ($existFinancerCount == 0) {
			echo "<div class='alert-box alert'>Financer Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {

				$financer_name = ($_POST['financer_name']);
				$hold_days = ($_POST['hold_days']);
				$status = ($_POST['status']);
				$extendable = ($_POST['extendable']);

				try {
					$sql = $db->prepare("UPDATE financer SET financer_name=:financer_name, hold_days=:hold_days, status=:status, extendable=:extendable WHERE financer_id=:financer_id LIMIT 1");

					$sql->execute(array(
						':financer_name' => $financer_name,
						':hold_days' => $hold_days,
						':status' => $status,
						':extendable' => $extendable,
						':financer_id' => $_GET['id']
					));

					echo "<div class='alert-box succes'>Showroom Update Successful</div>";
					echo "<script>window.history.go(-2);</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existFinancerRows = $existFinancerSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existFinancerRows as $existFinancerRows) {
	?>
				<form name="myForm" action="" method="post" onsubmit="return validateForm();">

					<div class="large-12 panel columns">

						<div class="large-12 columns">
							<label for="">Name:</label>
							<input type="text" name="financer_name" id="financer_name" value="<?php echo $existFinancerRows['financer_name']; ?>">
						</div>

						<div class="large-12 columns">
							<label for="">Holding Days:</label>
							<input type="text" name="hold_days" id="hold_days" value="<?php echo $existFinancerRows['hold_days']; ?>">
						</div>

						<div class="large-12 columns">
							<label for="">Status</label>
							<select name="status" id="status">
								<option value="1" <?php if ($existFinancerRows['status'] == '1') {
														echo "selected";
													} ?>>Active</option>
								<option value="0" <?php if ($existFinancerRows['status'] == '0') {
														echo "selected";
													} ?>>Deactive</option>
							</select>
							<br>
						</div>

						<div class="large-12 columns">
							<label for="">Is Extendable</label>
							<select name="extendable" id="extendable">
								<option value="yes" <?php if ($existFinancerRows['extendable'] == 'yes') {
														echo "selected";
													} ?>>Yes</option>
								<option value="no" <?php if ($existFinancerRows['extendable'] == 'no') {
														echo "selected";
													} ?>>No</option>
							</select>
							<br>
						</div>

					</div>


					<div class="rows">
						<div class="large-12 panel columns">
							<button type="submit" name="submit" class="button">Submit</button>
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
	function validateForm() {
		var name = $("#name").val();
		var contact = $("#contact").val();
		var address = $("#address").val();

		if (name == '') {
			alert('Please Enter Name');
			$("#name").focus();
			return false;
		} else if (contact == '') {
			alert('Please Enter Contact #');
			$("#contact").focus();
			return false;
		} else if (address == '') {
			alert('Please Enter Address');
			$("#username").focus();
			return false;
		} else {
			return true;
		}
	}
</script>