<?php
if (!defined('direct')) {
  die('Sorry');
}
?>
<div class="row">
  <h3>DELETE DEPOSIT ACCOUNT:</h3>
  <?php
  if (isset($_GET['id'])) {

    $checkQuery = "SELECT * FROM deposit_accounts WHERE depositaccount_Id=:depositaccount_Id LIMIT 1";
    $checkSql = $db->prepare($checkQuery);
    $checkSql->execute(array(':depositaccount_Id' => $_GET['id']));
    $checkCount = $checkSql->rowCount();
    if ($checkCount == 0) {
      echo "<div class='alert-box alert'>Deposit account not found</div>";
    } else {

      if (isset($_POST['submit'])) {

        try {

          $deleteSql = $db->prepare("DELETE FROM deposit_accounts WHERE depositaccount_Id=:depositaccount_Id");
          $deleteSql->execute(array(':depositaccount_Id' => $_GET['id']));

          echo "<div class='alert-box success'>Deposit account deleted successfully...!</div>";
          echo "<script>window.location='" . $siteurl . "/staff/view-depositaccount';</script>";
        } catch (PDOException $e) {
          echo "<div class='alert-box alert'>" . $e . "</div>";
        }
      }

      $checkRows = $checkSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($checkRows as $checkRows) {

  ?>

        <form name="myForm" action="" method="post">

          <div class="rows">
            <div class="large-12 panel columns">
              <label for="">Are your sure you want to delete this account (<?php echo $checkRows['depositaccount_Name']; ?>) ?</label>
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