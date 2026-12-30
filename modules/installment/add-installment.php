<?php
if (!defined('direct')) {
	die('Sorry No Direct Acccess');
}
?>

<div class="large-12 columns">
	<h1>Add Installment</h1>
	<?php
	if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {
		$sql = "SELECT * FROM installments WHERE user=:user LIMIT 1";
		$q = $db->prepare($sql);
		$q->execute(array(':user' => $_GET['id']));
		$rows = $q->rowCount();
		if ($rows == 0) {
			try {
				$sql = "INSERT into installments(product_id,first_payment,balance,next_due_date,monthly_payment,date,
            			user,duration,installment_type,agent_id,taken_by)
VALUES(:product_id,:first_payment,:balance,:next_due_date,:monthly_payment,:date,
            			:user,:duration,:installment_type,:agent_id,:taken_by)";
				$q = $db->prepare($sql);
				$date = strtotime("+30 days", strtotime($_POST['date']));
				$next_due_date = date('Y-m-d H:i:s', $date);
				$q->execute(
					array(
						':product_id' => $_POST['product'],
						':first_payment' => $_POST['min_advance'],
						':balance' => $_POST['total_payment'],
						':next_due_date' => $next_due_date,
						':monthly_payment' => $_POST['monthly_payment'],
						':date' => $_POST['date'],
						':user' => $_POST['user'],
						':duration' => $_POST['installment_duration'],
						':installment_type' => "basic",
						':agent_id' => $_SESSION['agent_id'],
						':taken_by' => $_SESSION['staff_id']
					)
				);
				$installment = $db->lastInsertId();
				echo "<h2>" . $installment . "</h2>";

				$sql = "UPDATE products SET status=:status WHERE id=:id_p LIMIT 1";
				$q = $db->prepare($sql);
				$q->execute(array(
					':status' => '1',
					':id_p' => (int) $_POST['product']
				));


				$sql = "INSERT into payments(installment_id,amount,payment_date,taken_by,type,method,balance,agent_id)
VALUES(:installment_id,:amount,:payment_date,:taken_by,:type,:method,:balance,:agent_id)";
				$q = $db->prepare($sql);
				$q->execute(array(
					':installment_id' => $installment,
					':amount' => $_POST['min_advance'],
					':payment_date' => $_POST['date'],
					':taken_by' => $_SESSION['staff_id'],
					':type' => "first",
					':method' => $_POST['payment-method'],
					':balance' => $_POST['total_payment'],
					':agent_id' => $_SESSION['agent_id']
				));
				$last = $db->lastInsertId();
				echo "<div class='alert-box success'>Installment Created</div>";
				echo "<a class='button success small' href='" . $siteurl . "modules/reports/reciept.php?id=" . $last . "'
	target='_blank'>Print Reciept</a>";
			} catch (PDOException $e) {
				echo "<div class='alert-box alert'>" . $e . "</div>";
			}
		} else {
			echo "<div class='alert-box alert'>This User Already Have Installment</div>";
		}
	} else {
	}
	$_SESSION['key'] = mt_rand(1, 1000);
	?>
	<?php
	if (isset($_GET['id'])) {
		$sql = "SELECT * FROM members WHERE id=:id LIMIT 1";
		$q = $db->prepare($sql);
		$q->execute(array(
			':id' => $_GET['id']
		));

		$rows = $q->rowCount();
		if ($rows == 0) {
			echo "<div class='alert-box alert'>Member Not Found</div>";
		} else {
			$row = $q->fetchAll(PDO::FETCH_ASSOC);
			foreach ($row as $row) {

	?>
				<form action="" class="custom payment-form" onsubmit="return checkinform();" method="post">
					<input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
					<p>Customer:</p>
					<div class="alert-box secondary">
						<a class="payments" href="<?php echo $siteurl; ?>api.php?type=customer&id=<?php echo $row['id']; ?>"><?php echo $row['fullname']; ?></a>
					</div>
					<p>Installment Date:</p>
					<input id="date" type="text" name="date" value="<?php echo date('Y-m-d H:i:s'); ?>">
					<span class="alert-box">Installment Start Date:</span>
					<p>Payment Method:</p>
					<select name="payment-method" id="payment-method">
						<option value="">Select</option>
						<option value="cash">Cash</option>
						<option value="cheque">Cheque</option>
						<option value="card">Card</option>
					</select>


					<?php
					$query = "SELECT * FROM products WHERE id=:id";
					$qq = $db->prepare($query);
					$qq->execute(array(':id' => $row['product']));
					$rows1 = $qq->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows1 as $r) {
						echo "<div class='large-12 panel text-center columns'>";
						echo "<h3>Product:</h3>";

						echo "<h4><a class='payments' href='" . $siteurl . "api.php?type=product&id=" . $r['id'] . "'>
								" . $r['name'] . "</a>
								 (" . $r['engine_no'] . ")</h4>";
						echo "</div>";

						$sale = $r['sale_price'];
						$min_advance = $row['min_advance'];
						$durationP = $row['installment_duration'];

						$SubTotal = $sale - $min_advance;
						if ($durationP == "3") {
							$InstallmentCharge = "0";
						} else {
							$InstallmentCharge = $SubTotal * 0.025;
						}


						$TotalInstallmentCharge = $InstallmentCharge * $durationP;

						$MonthlyInstallment = $durationP * $InstallmentCharge;

						$FinalPrice = $TotalInstallmentCharge + $SubTotal;
						$MonthlyPaymentFinal = $FinalPrice / $durationP;



					?>
						<hr>

						<div class="large-3 panel callout columns text-center">
							<h3>Advance:</h3>
							<hr>
							<h4><?php echo $row['min_advance']; ?></h4>
						</div>
						<div class="large-3 panel columns text-center">
							<h3>Duration:</h3>
							<hr>
							<h4><?php echo $row['installment_duration']; ?></h4>
						</div>
						<div class="large-3 panel callout columns text-center">
							<h3>Monthly Payment:</h3>
							<hr>
							<h4><?php echo number_format((float)$MonthlyPaymentFinal, 2, '.', ''); ?></h4>
						</div>


						<div class="large-3  panel text-center columns">
							<h3>Total Price:</h3>
							<hr>
							<h4><?php echo number_format((float)$FinalPrice, 2, '.', ''); ?> MRF</h4>
						</div>
						<input type="hidden" name="user" value="<?php echo $row['id']; ?>">
						<input type="hidden" name="product" value="<?php echo $r['id']; ?>">
						<input type="hidden" name="min_advance" value="<?php echo $row['min_advance']; ?>">
						<input type="hidden" name="installment_duration" value="<?php echo $row['installment_duration']; ?>">
						<input type="hidden" name="monthly_payment" value="<?php echo number_format((float)$MonthlyPaymentFinal, 2, '.', ''); ?>">
						<input type="hidden" name="total_payment" value="<?php echo number_format((float)$FinalPrice, 2, '.', ''); ?>">

						<button type="submit" name="submit" class="button large success">Submit</button>
				</form>

<?php
					}
				}
			}
		}
?>
</div>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
	$(document).ready(function() {

		$('*[name=date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});

	});

	function checkinform() {
		var method = $("#payment-method").val();
		var date = $("#date").val();
		if (method == "") {
			alert('Please Select Payment Method');
			$("#method").focus();
			return false;
		}
		if (date == "") {
			alert('Please Enter Installment Date');
			$("#date").focus();
			return false;

		}
		return true;
	}

	$("a.payments").colorbox();
</script>