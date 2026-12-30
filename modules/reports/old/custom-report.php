<?php
$sql = "SELECT * FROM products WHERE status='1' ORDER by name ASC";

$q = $db->prepare($sql);
$q->execute();
$row = $q->fetchAll(PDO::FETCH_ASSOC);

echo "<table class='large-12 columns'>";
echo "<tr>";
echo "<td>#</td>";
echo "<td>Product</td>";
echo "<td>Engine No:</td>";
echo "<td>Registration Number:</td>";
echo "<td>Installment Date</td>";
echo "<td>Balance</td>";
echo "<td>Duration</td>";
echo "<td>Customer</td>";
echo "</tr>";

$i = 1;

foreach($row as $row) {

	echo "<tr>";
	echo "<td>".$i."</td>";
	echo "<td>".$row['name']."</td>";
	echo "<td>".$row['engine_no']."</td>";
	echo "<td>".$row['registration_number']."</td>";



	$query = "SELECT * FROM installments WHERE product_id='".$row['id']."' LIMIT 1";
	$qq = $db->prepare($query);
	$qq->execute();
	$row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
	foreach($row1 as $row1) {

		echo "<td>".$row1['date']."</td>";
		echo "<td>".$row1['balance']."</td>";
		echo "<td>".$row1['duration']."</td>";

		$qqq = $db->prepare("SELECT * FROM members WHERE id='".$row1['user']."' LIMIT 1");
		$qqq->execute();
		$row2 = $qqq->fetchAll(PDO::FETCH_ASSOC);
		foreach($row2 as $row2) {
			echo "<td>".$row2['fullname']."</td>";
		}

	}
	$i++;
	echo "</tr>";
}
echo "</table>";

?>