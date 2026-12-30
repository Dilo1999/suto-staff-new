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
    <table class="large-12 columns">
      <thead>
        <tr>
          <td>Date:</td>
          <td>Total Paid:</td>
          <td>Brand:</td>
          <td>Engine No:</td>
        </tr>
      </thead>
   
  
     
  <?php
 
define('direct', 'true');
include '../../config.php';
$sql = "SELECT * FROM members WHERE type='cash' ORDER BY fullname ASC";
  $q = $db->prepare($sql);
  $q->execute();
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  $i = 1;
  foreach($rows as $row ){
  echo "<tr>";

    $sql2 = "SELECT * FROM payments where user='".$row['id']."' LIMIT 1";
    $qq = $db->prepare($sql2);
    $qq->execute();
    $row1 = $qq->fetchAll(PDO::FETCH_ASSOC);

    foreach($row1 as $row1) {
      echo "<td>".$row1['payment_date']."</td>";
      $total = $row1['max_discount'] - $row1['amount'];
      echo "<td>".$total."</td>";
      $sql3 = "SELECT * FROM products WHERE id='".$row1['product']."' LIMIT 1";
      $qqq = $db->prepare($sql3);
      $qqq->execute();
      $row2 = $qqq->fetchAll(PDO::FETCH_ASSOC);
      foreach($row2 as $row2) {
        echo "<td>".$row2['name']."</td>";
        echo "<td>".$row2['engine_no']."</td>";
      

      }
    }
    $i++;
    echo "</tr>";
  }
  ?>
</table>