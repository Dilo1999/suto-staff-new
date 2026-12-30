<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Add Promotion:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$name = $_POST['name'];
		$promo_code = ($_POST['promo_code']);
		$type = ($_POST['type']);
		$discount = ($_POST['discount']);
		$advance = ($_POST['advance']);
		$start_date = ($_POST['start_date']);
		$end_date = ($_POST['end_date']);
		$status = ($_POST['status']);

		try {
			$promoQuery = "INSERT INTO promotions(name, type, start_date, end_date, status, promo_code, created_date, created_by, discount, advance) 
			VALUES (:name, :type, :start_date, :end_date, :status, :promo_code, :created_date, :created_by, :discount, :advance)";

			$promoSql = $db->prepare($promoQuery);
			$promoSql->execute(array(
				':name' => $name,
				':type' => $type,
				':start_date' => $start_date,
				':end_date' => $end_date,
				':status' => $status,
				':promo_code' => $promo_code,
				':created_date' => date('Y-m-d H:i:s'),
				':created_by' => $_SESSION['staffname'],
				':discount' => $discount,
				':advance' => $advance
			));

			echo "<div class='alert-box success'>Promotion added</div>";
			echo "<script>window.history.go(-2);</script>";
		} catch (PDOException $e) {
			echo "<div class='alert-box alert'>" . $e . "</div>";
		}
	}
	?>
	<form name="myForm" action="" method="post" onsubmit="return validateForm();">

		<div class="large-12 panel columns">

			<div class="large-6 columns">
				<label for="">Name:</label>
				<input type="text" name="name" id="name" />
			</div>

			<div class="large-6 columns">
				<label for="">Promo Code :</label>
				<input type="text" name="promo_code" id="promo_code" />
			</div>

			<div class="large-12 columns">
				<label for="">Type :</label>
				<select name="type" id="type">
					<option value="" selected>Select</option>
					<option value="discount">Discount</option>
					<option value="advance">Advance</option>
					<option value="both">Both</option>
				</select>
				<br>
			</div>

			<div class="large-12 columns" id="discountDiv" style="display:none;">
				<label for="">Discount :</label>
				<input type="text" name="discount" id="discount" />
			</div>

			<div class="large-12 columns" id="advanceDiv" style="display:none;">
				<label for="">Advance :</label>
				<input type="text" name="advance" id="advance" />
			</div>

			<div class="large-6 columns">
				<label for="">Start Date:</label>
				<input type="text" name="start_date" id="start_date">
			</div>

			<div class="large-6 columns">
				<label for="">End Date:</label>
				<input type="text" name="end_date" id="end_date">
			</div>

			<div class="large-12 columns">
				<label for="">Status :</label>
				<select name="status" id="status">
					<option value="active" selected>Active</option>
					<option value="deactive">Deactive</option>
					<option value="expired">Expired</option>
				</select>
				<br>
			</div>
			<hr>

			<div class="large-12 columns">
				<div class="alert-box info radius">Promotion created by: <?php echo $_SESSION['staffname']; ?></div>
				<div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
				<button type="submit" name="submit" class="button">Submit</button>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>


<script type="text/javascript">
	$(document).ready(function() {

		$('#discount').mask("###0.00", {
			reverse: true
		});
		$('#advance').mask("###0.00", {
			reverse: true
		});

		$('*[name=end_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});

		$('*[name=end_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
	});


	$('#promo_code').keyup(function(e) {
		if (this.value.length < 6) {
			this.value = 'PROMO_';
		} else if (this.value.indexOf('PROMO_') !== 0) {
			this.value = 'PROMO_' + String.fromCharCode(e.which).toLowerCase();
		}
	});


	$("#type").on('change', function() {
		$("#discountDiv").hide();
		$("#advanceDiv").hide();

		var type = $(this).val();
		if (type == 'both') {
			$("#discountDiv").show();
			$("#advanceDiv").show();
		} else if (type == 'discount') {
			$("#discountDiv").show();
		} else if (type == 'advance') {
			$("#advanceDiv").show();
		} else {
			$("#discountDiv").hide();
			$("#advanceDiv").hide();
		}
	});

	function validateForm() {
		var name = $("#name").val();
		var promo_code = $("#promo_code").val();
		var type = $("#type").val();
		var discount = $("#discount").val();
		var advance = $("#advance").val();
		var start_date = $("#start_date").val();
		var end_date = $("#end_date").val();
		var status = $("#status").val();

		if (name == '') {
			$("#info-box").empty().html("<span style='color:red;'>Please enter name...!</span>");
			return false;
		} else if (promo_code == '') {
			$("#info-box").empty().html("<span style='color:red;'>Please enter promo code...!</span>");
			return false;
		} else if (start_date == '') {
			$("#info-box").empty().html("<span style='color:red;'>Please enter start_date...!</span>");
			return false;
		} else if (end_date == '') {
			$("#info-box").empty().html("<span style='color:red;'>Please enter end_date...!</span>");
			return false;
		} else if (type == "") {
			$("#info-box").empty().html(
				"<span style='color:red;'>Please select type...!</span>");
			return false;
		} else if (type == "both" && discount == "") {
			$("#info-box").empty().html(
				"<span style='color:red;'>Please enter discount...!</span>");
			return false;
		} else if (method == "both" && advance == "") {
			$("#info-box").empty().html(
				"<span style='color:red;'>Please enter advance...!</span>");
			return false;
		} else if (type == "discount" && discount == "") {
			$("#info-box").empty().html(
				"<span style='color:red;'>Please enter discount...!</span>");
			return false;
		} else if (method == "advance" && advance == "") {
			$("#info-box").empty().html(
				"<span style='color:red;'>Please enter advance...!</span>");
			return false;
		} else if (status == "") {
			$("#info-box").empty().html(
				"<span style='color:red;'>Please select status...!</span>");
			return false;
		} else {
			return true;
		}
	}
</script>