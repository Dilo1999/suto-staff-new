<html>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<head>

<style>
	@charset "utf-8";
	@font-face{font-family:"MV Waheed";src:url('http://assets.haveeru.com.mv/fonts/mv_waheed.otf') format("opentype")}@font-face{font-family:"MV Faseyha";src:url('http://assets.haveeru.com.mv/fonts/mv_faseyha.otf')}
	.faseyha { 
		font-family: "MV Waheed";
		font-size: 14px;
		text-align: right;
	}
</style>
</head>
<body>
<?php 
// define('direct', 'true');
// include '../../config.php';
// echo "<h2>3 Months Installment Plan Update</h2>";
// echo "<table width='100%' border='1'>";
// echo "<tr>";
// echo "<td>Installment Duration</td> <td>Monthly Payment (old)</td>
// <td>Total Payment (old)</td>
//  <td>Advance</td> <td>Monthly Payment</td>
// <td>Balance</td>
//  <td>Product</td><td>Customer</td></tr>";
// $sql = "SELECT * FROM installments WHERE duration='3'";
// $q = $db->prepare($sql);
// $q->execute();
// $rows = $q->fetchAll(PDO::FETCH_ASSOC);
// foreach($rows as $rows) {
// 	echo "<tr>";
// 	$query = "SELECT * FROM products WHERE id='".$rows['product_id']."' LIMIT 1";
// 	$qq = $db->prepare($query);
// 	$qq->execute();
// 	$row = $qq->fetchAll(PDO::FETCH_ASSOC);
// 	foreach ($row as $row) {

// 		$sale = $row['sale_price'];
// $advance = $rows['first_payment'];
// $duration = $rows['duration'];
// $SubTotal = $sale-$advance;
// 								$InstallmentCharge = "0";

// $TotalInstallmentCharge = $InstallmentCharge*$duration;

// $MonthlyInstallment = $duration*$InstallmentCharge;
// $FinalPrice = $TotalInstallmentCharge+$SubTotal;
// $MonthlyPaymentFinal = $FinalPrice / $duration;
// echo "<td>".$rows['duration']."</td>";
// echo "<td>".$rows['monthly_payment']."</td>";
// echo "<td>".$rows['balance']."</td>";
// echo "<td>".$rows['first_payment']."</td>";
// echo "<td>".number_format($MonthlyPaymentFinal, 2)."</td>";
// echo "<td>".number_format($FinalPrice, 2)."</td>";
// echo "<td>".$row['name']." - ".$row['engine_no']."</td>";
// $c = $db->prepare("SELECT * FROM members WHERE id='".$rows['user']."' LIMIT 1");
// $c->execute();
// $crow = $c->fetchAll(PDO::FETCH_ASSOC);
// foreach($crow as $crow) {
// 	echo "<td>".$crow['fullname']." - ".$crow['id_no']."</td>";
// }
// // echo "<h1>".$MonthlyPaymentFinal."</h1>";

// // echo "<h2>".$FinalPrice."</h2>";

// $update = $db->prepare("UPDATE installments SET monthly_payment='".$MonthlyPaymentFinal."', balance='".$FinalPrice."' WHERE id='".$rows['id']."'");
// $update->execute();

// 	}
// 	echo "</tr>";
// }
// echo "</table>";


include 'thaana_date.obj.php';

$sale = "72500.00";
$advance = "40000";
$duration = "3";
$SubTotal = $sale-$advance;
if($duration =="3") {
$InstallmentCharge = "0";
}
else {
$InstallmentCharge = $SubTotal * 0.025;
}
								

$TotalInstallmentCharge = $InstallmentCharge*$duration;

$MonthlyInstallment = $duration*$InstallmentCharge;
$FinalPrice = $TotalInstallmentCharge+$SubTotal;
$MonthlyPaymentFinal = $FinalPrice / $duration;

// echo "<h1>".$MonthlyPaymentFinal."</h1>";

// echo "<h2>".$FinalPrice."</h2>";

echo "<table width='100%' border='1'>";
echo "<tr><td class='faseyha'>ތާރީޙް</td><td>Amount</td></tr>";
for ($i=1; $i<=36; $i++) { 

	$date = Thaana_Date::format('Y M j', strtotime("+$i month"));
	echo "<tr>";
	// echo "<td>".$i."</td>";
	echo "<td><span class='faseyha'>".$date."</span></td>";
	echo "<td>".number_format($MonthlyPaymentFinal, 2)."</td>";
	echo "</tr>";
//echo '<option value="'.date('2014-07-18', strtotime("+$i month")).'">'.date('Y-m', strtotime("+$i month")).'</option>';
 } 

echo "</table>";?>
</body>
</html>