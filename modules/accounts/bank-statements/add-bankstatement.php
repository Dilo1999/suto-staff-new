<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>ADD BANK STATEMENT:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$posted_date = $_POST['posted_date'];
		$effective_date = $_POST['effective_date'];
		$transaction_description_1 = $_POST['transaction_description_1'];
		$transaction_description_2 = $_POST['transaction_description_2'];
		$reference_number = $_POST['reference_number'];
		$credit_amount = $_POST['credit_amount'];

		try {
			$checkQuery = "SELECT * FROM bank_statements WHERE posted_date=:posted_date AND effective_date=:effective_date AND transaction_description_1=:transaction_description_1 AND reference_number=:reference_number";
			$checkSql = $db->prepare($checkQuery);
			$checkSql->execute(array(':posted_date' => $posted_date, ':effective_date' => $effective_date, ':transaction_description_1' => $transaction_description_1, ':reference_number' => $reference_number));
			$checkCount = $checkSql->rowCount();

			if ($checkCount > 0) {
				echo "<div class='alert-box alert'>Error...! " . $checkCount . " bank statement already exists({$reference_number})...!</div>";
			} else {

				$insertQuery = "INSERT INTO bank_statements(posted_date, effective_date, reference_number, transaction_description_1, transaction_description_2, credit_amount, created_Date, created_By) 
				VALUES (:posted_date, :effective_date, :reference_number, :transaction_description_1, :transaction_description_2, :credit_amount, :created_Date, :created_By)";

				$insertSql = $db->prepare($insertQuery);
				$insertSql->execute(array(
					':posted_date' => $posted_date,
					':effective_date' => $effective_date,
					':reference_number' => $reference_number,
					':transaction_description_1' => $transaction_description_1,
					':transaction_description_2' => $transaction_description_2,
					':credit_amount' => $credit_amount,
					':created_Date' => date("Y-m-d H:i:s"),
					':created_By' => $_SESSION['staffname']
				));

				echo "<div class='alert-box success'>Statements added successfully</div>";
				echo "<script>window.location='" . $siteurl . "/staff/view-bankstatement';</script>";
			}
		} catch (PDOException $e) {
			echo "<div class='alert-box alert'>" . $e . "</div>";
		}
	}
	?>

	<form name="myForm" action="" method="post" onsubmit="return validateForm();">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 panel columns">

			<div class="large-6 columns">
				<label for="">Posted Date:</label>
				<input type="text" name="posted_date" id="posted_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
			</div>
			<div class="large-6 columns">
				<label for="">Effective Date:</label>
				<input type="text" name="effective_date" id="effective_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
			</div>

			<div class="large-6 columns">
				<label for="">Description 1:</label>
				<input type="text" name="transaction_description_1" id="transaction_description_1" value="<?php echo date('Y-m-d H:i:s'); ?>">
			</div>
			<div class="large-6 columns">
				<label for="">Description 2:</label>
				<input type="text" name="transaction_description_2" id="transaction_description_2">
			</div>

			<div class="large-6 columns">
				<label for="">Reference #:</label>
				<input type="text" name="reference_number" id="reference_number">
			</div>
			<div class="large-6 columns">
				<label for="">Credit Amount:</label>
				<input type="text" name="credit_amount" id="credit_amount">
			</div>

		</div>

		<div class="rows">
			<div class="large-12 panel columns">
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
		$('#credit_amount').mask("###0.00", {
			reverse: true
		});

		$('*[name=posted_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
		$('*[name=effective_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
		$('*[name=transaction_description_1]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});

	});

	function validateForm() {
		var posted_date = $("#posted_date").val();
		var effective_date = $("#effective_date").val();
		var transaction_description_1 = $("#transaction_description_1").val();
		var transaction_description_2 = $("#transaction_description_2").val();
		var reference_number = $("#reference_number").val();
		var credit_amount = $("#credit_amount").val();

		if (posted_date == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter posted date...!</span>");
			return false;
		} else if (effective_date == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter effective date...!</span>");
			return false;
		} else if (transaction_description_1 == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter description 1...!</span>");
			return false;
		} else if (transaction_description_2 == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter description 2...!</span>");
			return false;
		} else if (reference_number == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter reference number...!</span>");
			return false;
		} else if (credit_amount == "" || credit_amount == 0) {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter credit amount...!</span>");
			return false;
		} else {
			return true;
		}
	}
</script>