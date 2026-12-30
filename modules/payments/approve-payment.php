<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">

	<?php
	if (isset($_GET['id'])) {

		$payQuery = "SELECT paymas.*, mempro.product_id
   		FROM payment_master as paymas
    	JOIN member_products as mempro on paymas.user = mempro.member_id 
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

					try {

						$updateSql = $db->prepare("UPDATE payment_master SET isDiscountApproved=:isDiscountApproved, discountApprovedBy=:discountApprovedBy WHERE id=:paymasterId AND needDiscountApproval = 1 LIMIT 1");
						$updateSql->execute(array(
							':isDiscountApproved' => 'yes',
							':discountApprovedBy' => 'Approved by ' . $_SESSION['staffname'] . ' on ' . date('Y-m-d') . ', Receipt # R-' . $_GET['id'] . '',
							':paymasterId' => $_GET['id']
						));

						echo "<div class='alert-box succes'>Payment Approved Successfully</div>";
						echo "<script>window.history.go(-2);</script>";
					} catch (PDOException $e) {
						echo "<div class='alert-box alert'>" . $e . "</div>";
					}
				}
	?>

				<h3 style='text-transform: uppercase;'>APPROVE PAYMENT | R-<?php echo $payRows['id']; ?> | <?php echo $payRows['method']; ?> | [<?php echo $payRows['amount']; ?>] | [<?php echo $payRows['max_discount']; ?>] :</h3>
				<form name="myForm" action="" method="post" onsubmit="return validateForm();">

					<div class="large-12 panel columns">

						<div class="large-12 columns">
							<label for="">Are your sure you want to approve this payment ?</label>
							<hr>
							<button type="submit" name="submit" class="button success">Verify</button>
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

		$('*[name=verify_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
	});

	function validateForm() {
		var verify_date = $("#referenceDate").val();
		var depositaccount_Id = $("#depositaccount_Id").val();
		var referenceNumber = $("#referenceNumber").val();

		if (verify_date == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter verify date...!</span>");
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