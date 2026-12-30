 <?php
 ob_start(); 


  include 'config.php';
  $id = $_GET['id'];
  $id = (int) $id;

  $sql = "SELECT * from quotes WHERE id='".$id."' LIMIT 1";
  if($result = $db->query($sql)) {
  	while($row = $result->fetch_assoc()) { 
     

  		$ProductName = $row['product_name'];
  		$CustomerName = $row['customer_name'];
  		$CustomerContact = $row['contact'];
  		$IdNo = $row['id_no'];
  		$Date = $row['date'];
  		$ProductName = $row['product_name'];
  		$Color = $row['product_color'];
  		$CashPrice = $row['product_price'];
  		$Advance = $row['advance_payment'];
  		$Duration = $row['installment_duration'];
  		$Monthly = $row['monthly'];
  		$FinalPrice = $row['installment_amount'];






  ?>
  <link rel="stylesheet" href="../../stylesheets/normalize.css" />
  

  <link rel="stylesheet" href="../../stylesheets/app.css" />
  <style>
  p {
  	font-size:11px;
  	line-height: 13px;
  	font-weight:bold;
  	}
  	</style>
  	<br><br><p></p>
		<div class="large-12 columns">
	<div class="left">
		<img src="logo.png" alt="" width="150">
	</div>
	<div class="right">
		<img src="https://chart.googleapis.com/chart?chs=100x100&cht=qr&chl=http://litusautomobiles.com/verify/<?php echo $row['verify'];?>"  />
	</div>
	<div style="height:15px; display:block;"></div>
	
	<hr>
	<h4 class="text-center">Quotation:</h4>
	<div class="left">
	<p>To:<br><?php echo $CustomerName;?></p>
	<p><?php echo $CustomerContact;?><br>
ID Card No: <?php echo $IdNo;?></p>
</div>
<div class="right">
	<p>Date: <?php echo $Date;?></p>
 
</div>

<hr>

<table border="1" class="large-12 columns">
	<thead>
		<tr>
			<td>Product</td>
		
			<td>Cash Price:</td>
		</tr>
	</thead>

		<tr>
			<td><?php echo $ProductName;?></td>
			
			<td><?php echo $CashPrice;?></td>
		</tr>
	
</table>
<?php if($Advance > 1) { ?>
<table border="1" class="large-12 columns">
	<thead>
		<tr>
			
			<td>Advance Payment</td>
			<td>Duration:</td>
			<td>Monthly Payment:</td>
			<td>Total Payment:</td>
		</tr>
	</thead>

	<tr>
		
		<td><?php echo $Advance;?></td>
		<td><?php echo $Duration;?> Months</td>
		<td><?php echo number_format((float)$Monthly, 2, '.', '');?></td>
		<td><?php echo $FinalPrice;?></td>
	</tr>
</table>
<?php } ?>
<hr>



<div class="right large-4 columns">
	<h5 class="">Approved by:</h5>
	<p></p>
	<p></p>
	<br><br>

	<p class=""><?php 
	$query = "SELECT * FROM sales_staff WHERE id='".$row['taken_by']."' LIMIT 1";
		if($result2 = $db->query($query)) {
			while($row2 = $result2->fetch_assoc()) {
				echo $row2['fullname']; }} ?></p>
</div>

<div class="left large-5 columns">
	<h5>Litus Automobiles</h5>
	<p>
		H. Dhunburimaage &nbsp; | &nbsp; Janavaree Magu &nbsp; | &nbsp; <b>Hotline:</b> 7792289 &nbsp; 
		www.litusautomobiles.com
	</p>

</div>


		<?php

	}
}
	?>