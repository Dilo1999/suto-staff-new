<!DOCTYPE html>

<head>
	<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>

</head>

<body>

	<div class="row print">
		<h2>Balance Zero Report</h2>

		<div class="large-12 columns panel">
			<form action="" method="post">

				<label for="">From Date:</label>
				<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d H:i:s'); ?>">

				<label for="">To Date:</label>
				<input class="date" type="text" id="to_date" name="to_date" value="<?php echo date('Y-m-d H:i:s'); ?>">

				<label for="">Location:</label>
				<input class="date" type="text" id="location_id" name="location_id">

				<hr>
				<button name="submit" class="button small warning" type="submit">Generate</button>
				<button type="button" class="button small success" id="export_button">Export</button>
			</form>
		</div>

		<?php if (isset($_POST['submit'])) {
    echo '<h2>Date Range: ' . $_POST['from_date'] . ' - ' . $_POST['to_date'] . '</h2>';
  } ?>
	</div>


	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
	<script type="text/javascript">
		$(function() {
			$('.date').appendDtpicker({
				current: new Date(),
				dateFormat: "YYYY-MM-DD hh:mm",
				maxDate: new Date()
			});
		});

		function fnExcelReport(type) {
			var data = document.getElementById('datatable');

			var file = XLSX.utils.table_to_book(data, {
				sheet: "sheet1"
			});

			XLSX.write(file, {
				bookType: type,
				bookSST: true,
				type: 'base64'
			});
			var fileName = "Balance_Zero_Report_" + $("#from_date").val() + "_" + $("#to_date").val() + '.';
			XLSX.writeFile(file, fileName + type);
		}


		document.getElementById('export_button').addEventListener('click', () => {
			fnExcelReport('xlsx');
		});
	</script>




	<?php
 echo "<table class='large-12 columns' style= 'padding-left: 10px; padding-right: 10px;' id='datatable'>";
 echo '<thead>';
 echo '<tr>';
 echo '<td>Engine #</td><td>Frame #</td><td>Name</td><td>Balance</td></tr></thead>';
 $paymentquery = "SELECT * FROM payments WHERE ROUND(balance, 0) = 0 AND (type = 'installment' OR type = 'final') AND payment_date BETWEEN :from_date AND :to_date ORDER by type ASC";
 $paymentsql = $db->prepare($paymentquery);
 $paymentsql->execute([':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']]);
 $paymentrows = $paymentsql->fetchAll(PDO::FETCH_ASSOC);

 foreach ($paymentrows as $paymentrows) {
   echo '<tr>';

   $installmentquery = "SELECT * FROM installments WHERE id='" . $paymentrows['installment_id'] . "' LIMIT 1";
   $installmentsql = $db->prepare($installmentquery);
   $installmentsql->execute();
   $installmentrow = $installmentsql->fetchAll(PDO::FETCH_ASSOC);

   foreach ($installmentrow as $installmentrow) {
     $productzquery = "SELECT * FROM products WHERE id='" . $installmentrow['product_id'] . "' LIMIT 1";
     $productssql = $db->prepare($productzquery);
     $productssql->execute();
     $productsrows = $productssql->fetchAll(PDO::FETCH_ASSOC);

     foreach ($productsrows as $productsrows) {
       echo '<td>' . $productsrows['engine_no'] . '</td>';
       echo '<td>' . $productsrows['frame_no'] . '</td>';
       echo '<td>' . $productsrows['name'] . '</td>';
       echo '<td>' . $paymentrows['balance'] . '</td>';
     }
   }
   echo '</tr>';
 }
 echo '</table>';
 ?>
</body>

</html>
