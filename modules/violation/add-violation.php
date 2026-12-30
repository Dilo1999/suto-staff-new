<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Add Violation:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$product_id = (int) $_POST['product_id'];
		$amount = ($_POST['amount']);
		$status = ($_POST['status']);
		$type = ($_POST['type']);
		$remarks = ($_POST['remarks']);
		$violation_date = ($_POST['violation_date']);
		$reference = ($_POST['reference']);

		try {
			$violationQuery = "INSERT INTO violation(product_id, created_date, created_by, paid_date, violation_date, reference, amount, status, type, remarks) VALUES(:product_id, :created_date, :created_by, :paid_date, :violation_date, :reference, :amount, :status, :type, :remarks)";
			$violationSql = $db->prepare($violationQuery);
			$violationSql->execute(array(
				':product_id' => $product_id,
				':created_date' => date('Y-m-d H:i:s'),
				':created_by' => $_SESSION['staffname'],
				':paid_date' => NULL,
				':violation_date' => $violation_date,
				':reference' => $reference,
				':amount' => $amount,
				':status' => $status,
				':type' => $type,
				':remarks' => $remarks
			));

			echo "<div class='alert-box success'>Violation added</div>";
			echo "<script>window.history.go(-2);</script>";
		} catch (PDOException $e) {
			echo "<div class='alert-box alert'>" . $e . "</div>";
		}
	}
	?>
	<form name="myForm" action="" method="post" onsubmit="return validateForm();">
		<div class='large-12 columns' id="info-box"></div>

		<div class='large-12 panel columns'>

			<div class="rows">
				<div class="large-12 columns">
					<label for="">Select a product</label>
					<select name="product_id" id="product_id">
						<option value="0" selected>--- Choose Product ---</option>
						<?php
						$productQuery = "SELECT pro.*, mem.fullname, mem.id_no, mem.id as member_id
						FROM products as pro
						JOIN member_products as mempro on pro.id = mempro.product_id
						JOIN members as mem on mempro.member_id = mem.id
						WHERE !ISNULL(pro.registration_number)
						ORDER by mem.id ASC";

						$productSql = $db->prepare($productQuery);
						$productSql->execute();
						$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
						foreach ($productRows as $productRows) {
						?>
							<option value="<?php echo $productRows['id']; ?>">
								CUS-<?php echo sprintf("%06d", $productRows['member_id']); ?> | <?php echo "{$productRows['fullname']} ({$productRows['id_no']}) | {$productRows['engine_no']} | {$productRows['registration_number']}"; ?></option>
						<?php
						}
						?>
					</select>
				</div>
			</div>

			<div class="rows">
				<div class="large-6 columns">
					<select name="type" id="type">
						<option value="parking" selected>Parking</option>
						<option value="late_fine">Late Fine</option>
					</select>
				</div>
				<div class="large-6 columns">
					<label for="">Violation Date:</label>
					<input type="text" name="violation_date" id="violation_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
				</div>
			</div>

			<div class="rows">

				<div class="large-6 columns">
					<label for="">Reference #:</label>
					<input type="text" name="reference" id="reference" />
				</div>
				<div class="large-6 columns">
					<label for="">Amount:</label>
					<input type="text" name="amount" id="amount" />
				</div>
			</div>

			<div class="rows">
				<div class="large-12 columns">
					<select name="status" id="status">
						<option value="pending" selected>Pending</option>
						<option value="l_p">LITUS paid to MIRA</option>
						<option value="c_p">Customer paid to MIRA</option>
						<option value="c_p_l_p">Customer paid, LITUS paid to MIRA</option>
						<option value="c_un_l_p">Customer unpaid, LITUS paid to MIRA</option>
						<option value="c_p_l_un">Customer paid, LITUS unpaid to MIRA</option>
					</select>
				</div>
			</div>

			<div class="rows">
				<div class="large-12 columns">
					<label for="">Remarks:</label>
					<textarea name="remarks" id="remarks" rows="4" cols="50"></textarea>
				</div>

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
		$('#amount').mask("###0.00", {
			reverse: true
		});

		$('*[name=from_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD hh:mm",
			maxDate: new Date()
		});
		$('*[name=to_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD hh:mm",
		});
	});

	function validateForm() {
		var product_id = $("#product_id").val();
		var amount = $("#amount").val();
		var from_date = $("#from_date").val();
		var to_date = $("#to_date").val();
		var sticker_status = $("#sticker_status").val();
		var sticker_type = $("#sticker_type").val();

		if (product_id == "" || product_id == 0) {
			$("#info-box").empty().addClass("info-box").html("<span>Please select product...!</span>");
			return false;
		} else if (amount == "" || amount == 0) {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter amount...!</span>");
			return false;
		} else if (from_date == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select from date...!</span>");
			return false;
		} else if (to_date == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select to date...!</span>");
			return false;
		} else if (sticker_status == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select status...!</span>");
			return false;
		} else if (sticker_type == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please select type...!</span>");
			return false;
		} else {
			return true;
		}
	}
</script>