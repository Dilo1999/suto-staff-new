<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<style>
	input.checkbox {
		display: inline-block;
	}
</style>

<div class="row">
	<h3>Add Financer:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$financer_name = ($_POST['financer_name']);
		$hold_days = ($_POST['hold_days']);
		$status = ($_POST['status']);
		$extendable = ($_POST['extendable']);

		if (empty($financer_name)) {
			echo "<div class='alert-box alert'>Please Enter Name</div>";
		} else if (empty($hold_days)) {
			echo "<div class='alert-box alert'>Please Enter Holding Days</div>";
		} else {

			try {
				$staffQuery = "INSERT into financer(financer_name, hold_days, status, extendable) VALUES (:financer_name, :hold_days, :status, :extendable)";
				$staffSql = $db->prepare($staffQuery);
				$staffSql->execute(array(
					':financer_name' => $financer_name,
					':hold_days' => $hold_days,
					':status' => $status,
					':extendable' => $extendable
				));

				echo "<div class='alert-box success'>Location Added Successfully</div>";
				echo "<script>window.history.go(-2);</script>";
			} catch (PDOException $e) {
				echo "<div class='alert-box alert'>" . $e . "</div>";
			}
		}
	}

	if (isset($_POST['reset'])) {
		echo "<script>window.location='" . $siteurl . "/staff/view-financers';</script>";
	}
	?>

	<form name="myForm" action="" method="post" onsubmit="return validateForm();">

		<div class="large-12 panel columns">

			<div class="large-12 columns">
				<label for="">Name:</label>
				<input type="text" name="financer_name" id="financer_name">
			</div>

			<div class="large-12 columns">
				<label for="">Holding Days:</label>
				<input type="text" name="hold_days" id="hold_days">
			</div>

			<div class="large-12 columns">
				<label for="">Status</label>
				<select name="status" id="status">
					<option value="1" selected>Active</option>
					<option value="0">Deactive</option>
				</select>
			</div>

			<div class="large-12 columns">
				<label for="">Is Extendable?</label>
				<select name="extendable" id="extendable">
					<option value="yes" selected>Yes</option>
					<option value="no">No</option>
				</select>
			</div>
		</div>

		<div class="rows">
			<div class="large-12 panel columns">
				<button type="submit" name="submit" class="button">Submit</button>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>

<script type="text/javascript">
	function validateForm() {
		var financer_name = $("#financer_name").val();
		var hold_days = $("#hold_days").val();

		if (financer_name == '') {
			alert('Please Enter Name');
			$("#financer_name").focus();
			return false;
		} else if (hold_days == '') {
			alert('Please Enter Holding Days');
			$("#hold_days").focus();
			return false;
		} else {
			return true;
		}
	}
</script>