<?php
if (!defined('direct')) {
  die('Sorry');
}
?>
<div class="row">

  <?php
  if (isset($_GET['id'])) {

    $payQuery = "SELECT paymas.*, mempro.product_id
    FROM payment_master as paymas
    JOIN member_products as mempro on paymas.user = mempro.member_id 
    WHERE paymas.id=:payment_id 
    LIMIT 1";

    $paySql = $db->prepare($payQuery);
    $paySql->execute(array(':payment_id' => $_GET['id']));
    $payCount = $paySql->rowCount();

    if ($payCount == 0) {
      echo "<div class='alert-box alert'>Payment Receipt Not Found</div>";
    } else {

      $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($payRows as $payRows) {

        if (isset($_POST['submit'])) {

          $member_id = (int) $_POST['member_id'];
          $product_id = (int) $_POST['product_id'];
          $master_amount = (float) $_POST['master_amount'];
          $master_balance = (float) $_POST['master_balance'];
          $remarks = "Payment deleted due to : {$_POST['remarks']}";

          if ($remarks == "") {
            echo "<div class='alert-box alert'>Remarks cannot be empty...!</div>";
          } else {

            $checkQuery = "SELECT * FROM denominations WHERE DATE(denomination_Date)=DATE(:denomination_Date) AND location_Id=:location_Id LIMIT 1";
            $checkSql = $db->prepare($checkQuery);
            $checkSql->execute(array(':denomination_Date' => $payRows['payment_date'], ':location_Id' => $payRows['agent_id']));
            $checkCount = $checkSql->rowCount();

            if ($checkCount > 0) {
              echo "<div class='alert-box alert'>Denomination setteled for this date ({$payRows['payment_date']}), You cannot delete this payment</div>";
            } else {

              try {

                $deletePayMSql = $db->prepare("DELETE FROM payment_master WHERE id=:payment_id");
                $deletePayMSql->execute(array(':payment_id' => $_GET['id']));

                $deletePaySql = $db->prepare("DELETE FROM payments WHERE payment_master_id=:payment_id");
                $deletePaySql->execute(array(':payment_id' => $_GET['id']));

                if (file_exists("{$destination}slip_upload/{$payRows['referencePath']}")) {
                  unlink("{$destination}slip_upload/{$payRows['referencePath']}");
                }

                if (!empty($product_id)) {

                  $checkPayQuery = "SELECT * FROM payments WHERE user=:member_id ORDER BY payment_date DESC LIMIT 1";
                  $checkPaySql = $db->prepare($checkPayQuery);
                  $checkPaySql->execute(array(':member_id' => $member_id));
                  $checkPayRows = $checkPaySql->fetchAll(PDO::FETCH_ASSOC);
                  foreach ($checkPayRows as $checkPayRows) {

                    $next_due_date = $checkPayRows['payment_of'];
                    if ((float)$checkPayRows['balance'] == 0) {
                      $old_due_date =  strtotime("+1 months", strtotime($checkPayRows['payment_of']));
                      $next_due_date = date('Y-m-d H:i:s', $old_due_date);
                    }

                    $updateInstSql = $db->prepare("UPDATE installments SET next_due_date=:next_due_date, balance=:balance WHERE user=:member_id AND product_id=:product_id LIMIT 1");
                    $updateInstSql->execute(array(
                      ':next_due_date' => $next_due_date,
                      ':balance' => ($master_amount + $master_balance),
                      ':product_id' => $product_id,
                      ':member_id' => $member_id
                    ));
                  }
                }

                $sql = "INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)";
                $q = $db->prepare($sql);
                $q->execute(array(
                  ':remarks' => $remarks,
                  ':created_date' => date("Y-m-d H:i:s"),
                  ':created_by' => $_SESSION['staffname'],
                  ':member_id' => $member_id,
                ));

                echo "<div class='alert-box succes'>Deleted Successfully</div>";
                echo "<script>window.location='" . $siteurl . "customer/" . $member_id . "';</script>";
              } catch (PDOException $e) {
                echo "<div class='alert-box alert'>" . $e . "</div>";
              }
            }
          }
        }


  ?>

        <h3>Delete Payment Master (R-<?php echo $payRows['id']; ?>) (<?php echo $payRows['amount']; ?>):</h3>
        <form name="myForm" action="" method="post">
          <input type="hidden" name="member_id" value="<?php echo $payRows['user']; ?>">
          <input type="hidden" name="product_id" value="<?php echo $payRows['product_id']; ?>">
          <input type="hidden" name="master_amount" value="<?php echo $payRows['amount']; ?>">
          <input type="hidden" name="master_balance" value="<?php echo $payRows['balance']; ?>">

          <div class="rows">
            <div class="large-12 panel columns">
              <label for="">Reason for delete payment:</label>
              <textarea id="remarks" name="remarks" rows="4" cols="50"></textarea>
            </div>
          </div>

          <div class="rows">
            <div class="large-12 panel columns">
              <label for="">Are your sure you want to delete this payment ?</label>
              <hr>
              <button type="submit" name="submit" class="button alert">Delete</button>
            </div>
          </div>
        </form>

  <?php
      }
    }
  }
  ?>
</div>