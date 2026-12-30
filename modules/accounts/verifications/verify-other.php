<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">

	<?php
	if (isset($_GET['id'])) {

		$payQuery = "SELECT paymas.*, mempro.product_id, mem.id as member_id
   		FROM payment_master as paymas
    	JOIN member_products as mempro on paymas.user = mempro.member_id 
		JOIN members as mem on mempro.member_id = mem.id 
    	WHERE paymas.id=:payment_id 
    	LIMIT 1";

		$paySql = $db->prepare($payQuery);
		$paySql->execute(array(':payment_id' => $_GET['id']));
		$payCount = $paySql->rowCount();
		if ($payCount == 0) {
			echo "<div class='alert-box alert'>Payment Receipt Not Found</div>";
		} else {

			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($payRows as $payRows) {

				if (isset($_POST['submit'])) {

					$isFirstPay	 = $payRows['isFirstPay'];
					$member_id	 = $payRows['member_id'];

					$verify_date = $_POST['referenceDate'];
					$depositaccount_Id = $_POST['depositaccount_Id'];
					$referenceNumber = $_POST['referenceNumber'];

					try {

						$checkQuery = "SELECT * FROM bank_statements WHERE reference_number=:reference_number AND DATE(transaction_description_1)=DATE(:transaction_description_1) LIMIT 1";
						$checkSql = $db->prepare($checkQuery);
						$checkSql->execute(array(':reference_number' => $referenceNumber, ':transaction_description_1' => $verify_date));
						$checkCount = $checkSql->rowCount();

						if ($checkCount > 0) {
							$payRemarks = 'Payment manually verified by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . ' with bank statement';
							$bankRemarks = 'Bank statement manually verified by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . ', with [Receipt : R-' . $_GET['id'] . '] | [Customer : CUS-' . sprintf("%06d", $member_id) . ']';

							$updateSql = $db->prepare("UPDATE payment_master SET isVerified=:isVerified, verifiedBy=:verifiedBy, verifiedDate=:verifiedDate, remarks=:remarks, depositAccountId=:depositaccount_Id WHERE id=:paymasterId LIMIT 1");
							$updateSql->execute(array(
								':isVerified' => 'yes',
								':verifiedBy' => $_SESSION['staffname'],
								':verifiedDate' => date('Y-m-d'),
								':remarks' => $payRemarks,
								':depositaccount_Id' => $depositaccount_Id,
								':paymasterId' => $_GET['id']
							));

							$updateStatement = $db->prepare("UPDATE bank_statements SET is_verified=:is_verified, verified_remark=:verified_remark WHERE reference_number=:reference_number AND DATE(transaction_description_1)=DATE(:transaction_description_1) LIMIT 1");
							$updateStatement->execute(array(
								':is_verified' => 'yes',
								':verified_remark' => $bankRemarks,
								':reference_number' => $referenceNumber,
								':transaction_description_1' => $verify_date
							));

							//Automatcally add a remarks//
							if ($isFirstPay == true) {
								$remarksQuery = "INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)";
								$remarksSql = $db->prepare($remarksQuery);
								$remarksSql->execute(array(
									':remarks' => $payRemarks,
									':created_date' => date("Y-m-d H:i:s"),
									':created_by' => $_SESSION['staffname'],
									':member_id' => $member_id,
								));
							}
						} else {
							$payRemarks = 'Payment manually verified by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . '';

							$updateSql = $db->prepare("UPDATE payment_master SET isVerified=:isVerified, verifiedBy=:verifiedBy, verifiedDate=:verifiedDate, remarks=:remarks, depositAccountId=:depositaccount_Id WHERE id=:paymasterId LIMIT 1");
							$updateSql->execute(array(
								':isVerified' => 'yes',
								':verifiedBy' => $_SESSION['staffname'],
								':verifiedDate' => date('Y-m-d'),
								':remarks' => $payRemarks,
								':depositaccount_Id' => $depositaccount_Id,
								':paymasterId' => $_GET['id']
							));

							//Automatcally add a remarks//
							if ($isFirstPay == true) {
								$remarksQuery = "INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)";
								$remarksSql = $db->prepare($remarksQuery);
								$remarksSql->execute(array(
									':remarks' => $payRemarks,
									':created_date' => date("Y-m-d H:i:s"),
									':created_by' => $_SESSION['staffname'],
									':member_id' => $member_id,
								));
							}
						}

						echo "<div class='alert-box succes'>Payment Verified Successfully</div>";
						echo "<script>window.history.go(-2);</script>";
					} catch (PDOException $e) {
						echo "<div class='alert-box alert'>" . $e . "</div>";
					}
				}
	?>

				<h3 style='text-transform: uppercase;'>VERIFY PAYMENT | R-<?php echo $payRows['id']; ?> | <?php echo $payRows['method']; ?> | [<?php echo $payRows['amount']; ?>] :</h3>
				<form name="myForm" action="" method="post" onsubmit="return validateForm();">
					<div class='large-12 columns' id="info-box"></div>

					<div class="large-12 panel columns">

						<div class="large-9 columns">

							<div class="large-12 columns">
								<label for="">Reference Date:</label>
								<input type="text" class="date" id="referenceDate" name="referenceDate" value="<?php echo $payRows['referenceDate']; ?>">
							</div>

							<div class="large-12 columns">
								<label for="">Deposit Account:</label><?php echo $payRows['depositAccountId']; ?>
								<select id="depositaccount_Id" name="depositaccount_Id">
									<?php
									$accountQuery = "SELECT * FROM deposit_accounts ORDER BY depositaccount_Name ASC";
									$accountSql = $db->prepare($accountQuery);
									$accountSql->execute();
									$accountRows = $accountSql->fetchAll(PDO::FETCH_ASSOC);

									foreach ($accountRows as $accountRows) {
										echo "<option value='' selected>--- Select Account ---</option>";

										if ($payRows['depositAccountId'] == $accountRows['depositaccount_Id']) {
											echo "<option value='{$accountRows['depositaccount_Id']}' selected>{$accountRows['depositaccount_Name']}</option>";
										} else {
											echo "<option value='{$accountRows['depositaccount_Id']}'>{$accountRows['depositaccount_Name']}</option>";
										}
									}
									?>
								</select>
								<br>
							</div>

							<div class="large-12 columns">
								<label for="">Reference #:</label>
								<input type="text" id="referenceNumber" name="referenceNumber" value="<?php echo $payRows['referenceNumber']; ?>">
							</div>


							<div class="large-12 columns">
								<label for="">Are your sure you want to verify this payment ?</label>
								<hr>
								<button type="submit" name="submit" class="button success">Verify</button>
							</div>

						</div>

						<div class="large-3 columns">
							<?php
							// Fix: Use correct path - remove leading ./ and use siteurl for absolute path
							$slipPath = str_replace('./', '', $payRows['referencePath']);
							echo "<img style='display: block; margin-left: auto; margin-right: auto; width: 70%;' src='{$siteurl}{$slipPath}' onerror=\"this.src='{$siteurl}assets/images/no-image.png'; this.alt='Slip not found';\" />";
							?>
						</div>

					</div>
				</form>

	<?php
			}
		}
	}
	?>
</div>


<script src=" <?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
	$(document).ready(function() {

		$('*[name=referenceDate]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
	});

	function validateForm() {
		var referenceDate = $("#referenceDate").val();
		var depositaccount_Id = $("#depositaccount_Id").val();
		var referenceNumber = $("#referenceNumber").val();

		if (referenceDate == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter reference date...!</span>");
			return false;
		} else if (referenceNumber == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter reference #...!</span>");
			return false;
		} else if (depositaccount_Id == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select deposit account...!</span>");
			return false;
		} else {
			return true;
		}
	}

	function formatNumber(num) {
		return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
	}
</script>