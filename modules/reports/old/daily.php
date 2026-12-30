<?php
if (!defined('direct')) {
	die('sorry');
}
?>
<style>
	@media print {
		body {
			visibility: hidden;

		}

		.print {
			visibility: visible;
		}
	}
</style>

<div class="row print">
	<h2>Reports</h2>
	<div class="large-12 columns panel">
		<form action="" method="post">

			<select name="type" id="report-type" id="mySelect" onchange="myFunction()">
				<option value="">Select</option>
				<option value="sales">Sales reports</option>
				<option value="customers">Customers</option>
				<option value="installment">Installment</option>
				<option value="products">Product</option>
			</select>

			<button name="submit" class="button small warning" type="submit">Generate</button>
		</form>
	</div>


</div>


<script>
	function myFunction() {
		var x = document.getElementById("mySelect").value;
		console.log(x);
		document.getElementById("demo").innerHTML = "You selected: " + x;

		//   switch($report_type) {
		// 			case 'sales':
		// 			include 'sales-report.php';
		// 			break;

		// 			case 'customers':
		// 			include 'customer-reports.php';
		// 			break;

		// 			case 'installment':
		// 			include 'installment-reports.php';
		// 			break;

		// 			case 'products':
		// 			include 'products-reports.php';
		// 			break;

	}
</script>




<!-- <script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
		<script type="text/javascript">
		$(function(){
			$('.date').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
            dateFormat: 'Y-m-d H:i:s',
            maxDate: new Date()
				dateFormat: "YYYY-M-D"
			});

			$("#report-type").change(function() {
				var val = $(this).val();
				if(val =="product") {
					$("#product-types").show();
				}

			});
		});
	</script> -->