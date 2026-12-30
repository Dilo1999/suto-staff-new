 <?php
  error_reporting(0);
  session_start();
  include 'config.php';
  ?>
 <link rel="stylesheet" href="../../stylesheets/normalize.css" />
 <link rel="stylesheet" href="../../stylesheets/app.css" />
 <style>
   p {
     font-size: 11px;
     line-height: 1px;
     font-weight: bold;
   }

   @media print {
     .noPrint {
       display: none;
     }
   }
 </style>
 <?php

  if (isset($_GET['del'])) {
    $del = strip_tags($_GET['del']);
    $sql = $db->query("DELETE FROM payments WHERE id='" . $del . "' LIMIT 1");
  }

  if (isset($_GET['id'])) {

    $id = $_GET['id'];
    $user = "";
    $balance = "";
    $product = "";
    $next_due_date = "";
    $username = "";
    $productname = "";
    $product_id = "";
    $amount = "";
    $type = "";
    $payment_date = "";
    $registration_no = "";
    $taken_by = "";

    if ($id == "") {
      $sql = "SELECT * FROM payments ORDER by id DESC LIMIT 1";
    } else {
      $sql = "SELECT * FROM payments WHERE id='" . $id . "' LIMIT 1";
    }

    if ($result = $db->query($sql)) {
      while ($row = $result->fetch_assoc()) {

        $amount = $row['amount'];
        $type = $row['type'];
        $taken_by = $row['taken_by'];

        if ($row['type'] == "first") {
          $type = "Advance payment";
        }

        $payment_date = date_create($row['payment_date']);
        if ($type == "cash") {
          $user = $row['user'];
          $max_discount = $row['max_discount'];
        }

        $product_p  = $row['product'];
        $query = "SELECT * FROM installments WHERE id='" . $row['installment_id'] . "' LIMIT 1";

        if ($result1 = $db->query($query)) {

          while ($row1 = $result1->fetch_assoc()) {

            if ($type !== "cash") {
              $user = $row1['user'];
            }
            $balance = $row1['balance'];
            $product = $row1['product_id'];
            $next_due_date = $row1['next_due_date'];
          }
        }

        $query  = "SELECT * FROM members WHERE id='" . $user . "' LIMIT 1";
        if ($result1 = $db->query($query)) {

          while ($row1 = $result1->fetch_assoc()) {
            $username = $row1['fullname'];
          }
        }


        if ($row['type'] == "cash") {
          $query  = "SELECT * FROM products WHERE id='" . $product_p . "' LIMIT 1";

          if ($result1 = $db->query($query)) {
            while ($row1 = $result1->fetch_assoc()) {
              $productname = $row1['name'];
              $product_id = $row1['id'];
              $engine_no = $row1['engine_no'];
              $color = $row1['color'];
              $registration_no = $row1['registration_number'];
            }
          }
        } else {

          $query  = "SELECT * FROM products WHERE id='" . $product . "' LIMIT 1";
          if ($result1 = $db->query($query)) {

            while ($row1 = $result1->fetch_assoc()) {
              $productname = $row1['name'];
              $product_id = $row1['id'];
              $engine_no = $row1['engine_no'];
              $color = $row1['color'];
              $registration_no = $row1['registration_number'];
            }
          }
        }

        $prepared_by = "";
        $getuser = "SELECT * FROM sales_staff WHERE id='" . $taken_by . "' LIMIT 1";

        if ($result122 = $db->query($getuser)) {
          while ($row12 = $result122->fetch_assoc()) {
            $prepared_by = $row12['fullname'];
          }
        }
  ?>
       <br>
       <br>
       <p></p>

       <div class="large-12 columns">
         <div class="">
           <img src="logo.png" alt="" width="150">
         </div>

         <div style="height:15px; display:block;"></div>
         <hr>

         <div class="large-12 columns">
           <h3 class="text-center">Sales Receipt</h3>
           <p class="text-center">Receipt No: <?php echo $row['id']; ?></p>
           <?php
            if (preg_match("/root/", $_SESSION['user_level']) or preg_match("/admin/", $_SESSION['user_level'])) {
            ?>
             <p class="text-center noPrint">
               <a href="reciept.php?del=<?php echo $row['id']; ?>">Delete</a>
             </p>
           <?php
            }
            ?>
           <hr>
         </div>

         <table class="large-12 columns" border="0" style="border:0;">
           <tr>
             <td>
               <p>Payment Recieved From: <?php echo $username; ?></p>
               <p>Cycle No: <?php echo $registration_no; ?></p>
               <p>Payment Mode: <?php echo $type; ?></p>
               <p>Prepared by: <?php echo $prepared_by; ?></p>
             </td>
             <td>
               <p>Date: <?php echo date_format($payment_date, 'jS F Y'); ?></p>
               <?php if ($type !== "cash") {
                ?>
                 <p>Balance: MRF <?php echo $balance; ?></p>
                 <p>Next Due Date: <?php echo $next_due_date; ?></p>
               <?php
                }
                ?>
             </td>
           </tr>
         </table>

         <table class="large-12 columns" border="1">
           <thead>
             <tr>
               <td>Details:</td>
               <td>Amount:</td>
             </tr>
           </thead>
           <tr>
             <td>
               <?php
                echo $productname;
                ?>
               (<?php echo $engine_no; ?>)
               (<?php echo $color; ?>)
               <?php if ($row['payment_of'] !== "0000-00-00") {

                  $month = date("M", strtotime($row['payment_of']));
                  $year = date("Y", strtotime($row['payment_of']));
                  echo "Payment for: " . $month . " - " . $year . "";
                }
                ?>
             </td>
             <td><?php echo $amount; ?></td>
           </tr>
           <tr>
             <td></td>
             <td>
               <?php
                if ($type == "cash") {

                  if (!empty($max_discount)) {

                    $max_discount_amount = $max_discount;
                    echo "Dicount: " . $max_discount_amount . "<br>";
                ?>
                   Total: <?php echo $amount - $max_discount_amount; ?> MRF
                   <?php
                  } else {
                    ?>Total: <?php echo $amount; ?> MRF<?php
                                                      }
                                                        ?>
                 <?php
                } else {
                  ?>
                   Total: <?php echo $amount; ?> MRF
                 <?php
                }
                  ?>
             </td>
           </tr>
         </table>

         <div class="left large-5 columns">
           <h5>Litus Automobiles</h5>
           <p>
             H.Fehifashuvi Aage &nbsp; | &nbsp; Janavaree Magu &nbsp; | &nbsp; <b>Hotline:</b> 7792289 &nbsp; | &nbsp; <b>Tel:</b> 3003777<br><br><br>
           <p></p>
           www.litusautomobiles.com
           </p>
         </div>
   <?php
      }
    }
  }
    ?>