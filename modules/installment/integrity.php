  <?php
   error_reporting(E_ALL);?>
   <link rel="stylesheet" href="../../stylesheets/normalize.css" />
  

  <link rel="stylesheet" href="../../stylesheets/app.css" />

  <style>
  .small {
  	font-size: 11px;
  	color:#000;
  	padding-top:3px;
  	text-align: center;
  }
 
  .left1 {
  	border:1px solid #000;
  	padding:10px;
  	margin:2px;
  	float:left;
  }
  	</style>
  
     
  <?php
 
define('direct', 'true');
include '../../config.php';

// $sql = "SELECT * FROM installments";
// $q = $db->prepare($sql);
// $q->execute();
// $row = $q->fetchAll(PDO::FETCH_ASSOC);
// foreach($row as $row) {

//   $query = "SELECT * FROM products WHERE status='1' AND  id='".$row['product_id']."' LIMIT 1";
//   $qq = $db->prepare($query);
//   $qq->execute();

//    $rowCount = $qq->rowCount();
//    if($rowCount == 2) {
//     echo "".$row['product_id']."";
//    }
//  }

// echo "<test>";
// $sql = "SELECT * FROM members WHERE type='cash'";
// $q = $db->prepare($sql);
// $q->execute();
// $rows = $q->fetchAll(PDO::FETCH_ASSOC);
// foreach($rows as $row) {
  
//   echo "<br>";
//   $query = "SELECT * FROM products WHERE status='2' AND user='".$row['id']."'";
//   $qq = $db->prepare($query);
//   $qq->execute();
//   $countRow = $qq->rowCount();
//   if($countRow ==0) {

//     echo "".$row['id']."";
//     echo "<br> <br>";
//   }
// }
	
	?>
	
	<?php 
// }

  // $sql = "SELECT * FROM numbers ORDER by id DESC";
  // $q = $db->prepare($sql);
  // $q->execute();
  // $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  // foreach($rows as $row) {
  //   $sql = "UPDATE products SET registration_number='".$row['reg_number']."' WHERE engine_no='".$row['engine_no']."' LIMIT 1";
  //   $qq =$db->prepare($sql);
  //   $qq->execute();
  // }



?>

<table class="large-12 columns">
<!--   <thead>
    <tr>
      <td>#</td>
      
      
      <td>Date:</td>
      <td>Duration</td>
         <td>Registration No:</td>
         <td>brand</td>
      <td>Color:</td>
      <td>Engine:</td>
      <td>Chasis:</td>
     
      <td>Full Name:</td>
      <td>Address:</td>
      <td>Contact:</td>
   
    </tr>
  </thead>
 -->
 <thead>
   <tr>
    <td>#</td>
    <td>Brand:</td>
    <td>Engine:</td>
    <td>Price:</td>
    <td>Date:</td>
    <td>Advance:</td>
    <td>Duration:</td>
    <td>Total Paid:</td>
    <td>Balance:</td>
    
 </thead>
  <?php 
  $i = 1;

  $sql = "SELECT * From installments ORDER by date  ASC";
  $q=  $db->prepare($sql);
  $q->execute();
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach($rows as $row) {
    $sql2 = "SELECT * from products WHERE id='".$row['product_id']."' LIMIT 1";
    $qq = $db->prepare($sql2);
    $qq->execute();
    $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
    echo "<tr>";
    echo "<td>".$i."</td>";
    foreach($row1 as $row1) {
      
      echo "<td>".$row1['name']."</td>";
      echo "<td>".$row1['engine_no']."</td>";
      echo "<td>".$row1['sale_price']."</td>";
     
    }
    echo "<td>".$row['date']."</td>";
 echo "<td>".$row['first_payment']."</td>";
 echo "<td>".$row['duration']."</td>";
      $sql3 = "SELECT amount,installment_id, SUM(amount) AS total FROM payments WHERE installment_id='".$row['id']."' LIMIT 1";
      $qqq = $db->prepare($sql3);
      $qqq->execute();
      $row2 = $qqq->fetchAll(PDO::FETCH_ASSOC);
      foreach($row2 as $row2) {
        echo "<td>".$row2['total']."</td>";
      }
      echo "<td>".$row['balance']."</td>";

$i++;
    
  }


  // $sql = "SELECT * FROM members WHERE type='cash' ORDER BY fullname ASC";
  // $q = $db->prepare($sql);
  // $q->execute();
  // $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  // $i = 1;
  // foreach($rows as $row ){
  //   echo "<tr>";
  //   echo "<td>".$i."</td>";
  //   echo "<td>".$row['fullname']."</td>";
  //   echo "<td>".$row['address']."</td>";
  //   echo "<td>".$row['contact_no']."</td>";

  //   $sql2 = "SELECT * FROM payments where user='".$row['id']."' LIMIT 1";
  //   $qq = $db->prepare($sql2);
  //   $qq->execute();
  //   $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);

  //   foreach($row1 as $row1) {
  //     echo "<td>".$row1['payment_date']."</td>";
  //     $sql3 = "SELECT * FROM products WHERE id='".$row1['product']."' LIMIT 1";
  //     $qqq = $db->prepare($sql3);
  //     $qqq->execute();
  //     $row2 = $qqq->fetchAll(PDO::FETCH_ASSOC);
  //     foreach($row2 as $row2) {
  //       echo "<td>".$row2['color']."</td>";
  //       echo "<td>".$row2['engine_no']."</td>";
  //       echo "<td>".$row2['frame_no']."</td>";
  //       echo "<td>".$row2['registration_number']."</td>";

  //     }
  //   }
  //   $i++;
  //   echo "</tr>";
  // }
  // $sql = "SELECT * FROM installments ORDER by id DESC";
  // $q = $db->prepare($sql);
  // $q->execute();
  // $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  // $i = 1;
  // foreach($rows as $row) {
  //   echo "<tr>";
  //   echo "<td>".$i."</td>";
  //   echo "<td>".$row['date']."</td>";
  //   echo "<td>".$row['duration']."</td>";
  //   $sql2=  "SELECT * FROM products WHERE id='".$row['product_id']."' LIMIT 1";
  //   $qq = $db->prepare($sql2);
  //   $qq->execute();
  //   $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
  //   foreach($row1 as $row1) {
  //     echo "<td>".$row1['registration_number']." -</td>";
  //     echo "<td>".$row1['name']."</td>";
  //     echo "<td>".$row1['color']."</td>";
  //     echo "<td>".$row1['engine_no']."</td>";
  //     echo "<td>".$row1['frame_no']."</td>";
  //   }
  //   $sql2 = "SELECT * FROM members WHERE id='".$row['user']."' LIMIT 1";
  //   $qq = $db->prepare($sql2);
  //   $qq->execute();
  //   $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
  //   foreach($row1 as $row1) {
  //     echo "<td>".$row1['fullname']."</td>";
  //     echo "<td>".$row1['address']."</td>";
  //     echo "<td>".$row1['contact_no']."</td>";
  //   }
  //   echo "</tr>";
  //   $i++;
  // }
  ?>
</table>

