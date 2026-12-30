<?php
if (!defined('direct')) {
	die('Sorry No Direct Access to this page');
}
?>

<h2>Generate Quotation</h2>
<?php
if (isset($_POST['submit'])) {
	$Customer = $_POST['name'];
	$id_no = $_POST['id_no'];
	$contact = $_POST['contact'];
	$Product = $_POST['product'];
	$CashPrice = "";
	$Duration = $_POST['duration'];
	$Advance = $_POST['advance'];
	$product_name = "";
	$product_color = "";
	$product_price = "";
	$hash = "" . $Customer . "" . $id_no . "";
	$sql = "SELECT * FROM products WHERE id=:id LIMIT 1";
	$q = $db->prepare($sql);
	$q->execute(array(':id' => $Product));
	$rows = $q->fetchAll(PDO::FETCH_ASSOC);
	foreach ($rows as $row) {
		$product_name = $row['name'];
		$product_color = $row['color'];
		$product_price = $row['sale_price'];
		$CashPrice = $row['sale_price'];
	}

	$SubTotal = $CashPrice - $Advance;
	$SubTotal1 = $CashPrice - $Advance;
	if ($Duration == "3") {
		$InstallmentCharge = "0";
	} else {
		$InstallmentCharge = $SubTotal * 0.025;
	}


	$TotalInstallmentCharge = $InstallmentCharge * $Duration;

	//echo "<h2>".$TotalInstallmentCharge."</h2>";
	//echo $Month1;

	//echo $InstallmentCharge;

	$MonthlyInstallment = $Duration * $InstallmentCharge;
	$FinalPrice = $TotalInstallmentCharge + $SubTotal + $Advance;

	$FinalPriceMonth = $TotalInstallmentCharge + $SubTotal;


	//echo "<p>".$FinalPrice."</p>";
	$MonthlyPaymentFinal = $FinalPriceMonth / $Duration;
	try {

		$sql = "INSERT into quotes(customer_name,contact,product_name,product_color,product_price,installment_duration,
			advance_payment,installment_amount,verify,taken_by,agent_id,monthly,id_no) 
VALUES(:customer_name,:contact,:product_name,:product_color,:product_price,:installment_duration,:advance_payment,
	:installment_amount,:verify,:taken_by,:agent_id,:monthly,:id_no)";
		$q = $db->prepare($sql);
		$q->execute(
			array(
				':customer_name' => $Customer,
				':contact' => $contact,

				':product_name' => $product_name,
				':product_color' => $product_color,
				':product_price' => $product_price,
				':installment_duration' => $_POST['duration'],
				':advance_payment' => $Advance,
				':installment_amount' => $FinalPrice,
				':verify' => hash('sha256', $hash),
				':taken_by' => $_SESSION['staff_id'],
				':agent_id' => $_SESSION['agent_id'],
				':monthly' => $MonthlyPaymentFinal,
				':id_no' => $_POST['id_no']
			)
		);
		$id = $db->lastInsertId();
		echo "<a class='button large success' href='" . $siteurl . "modules/reports/print-quote.php?id=" . $id . "'>Print</a>";
	} catch (PDOException $e) {
		echo "<div class='alert-box alert'>" . $e . "</div>";
	}
}
?>

<form action="" class="custom payment-form" method="post">
	<fieldset>
		<legend>
			Customer Details:
		</legend>
		<p>Name:</p>
		<input type="text" id="name" name="name">
		<p>Id Card:</p>
		<input type="text" id="id_no" name="id_no">
		<p>Contact</p>
		<input type="text" id="contact" name="contact">

	</fieldset>
	<fieldset>
		<legend>Product Details:</legend>
		<p>Product</p>
		<select name="product" id="product">
			<option value="">Select</option>
			<?php
			try {
				$sql = "SELECT * FROM products WHERE status='0' GROUP BY name ORDER by name ASC";
				$q = $db->prepare($sql);
				$q->execute();
				$rows = $q->fetchAll(PDO::FETCH_ASSOC);
				foreach ($rows as $row) {

					echo "<option value='" . $row['id'] . "'>" . $row['name'] . "</option>";
				}
			} catch (PDOException $e) {
				echo "<div class='alert-box alert'>" . $e . "</div>";
			}
			?>
		</select>


	</fieldset>

	<fieldset>
		<legend>Installment Details:</legend>
		<div class="large-6 columns">
			<p>Duration:</p>
			<input type="text" name="duration">
		</div>
		<div class="large-6 columns">
			<p>Advance Payment:</p>
			<input type="text" name="advance">
		</div>

		<hr>

		<button class="button large success" name="submit">Process</button>

	</fieldset>

</form>