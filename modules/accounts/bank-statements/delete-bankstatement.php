<?php
if (!defined('direct')) {
  die('Sorry');
}
?>
<div class="row">
  <h3>DELETE BANK STATEMENT:</h3>
  <?php
  if (isset($_GET['id'])) {

    $checkQuery = "SELECT * FROM bank_statements WHERE bankstatement_Id=:bankstatement_Id LIMIT 1";
    $checkSql = $db->prepare($checkQuery);
    $checkSql->execute(array(':bankstatement_Id' => $_GET['id']));
    $checkCount = $checkSql->rowCount();
    if ($checkCount == 0) {
      echo "<div class='alert-box alert'>Bank statement not found</div>";
    } else {

      if (isset($_POST['submit'])) {

        try {

          $deleteSql = $db->prepare("DELETE FROM bank_statements WHERE bankstatement_Id=:bankstatement_Id");
          $deleteSql->execute(array(':bankstatement_Id' => $_GET['id']));

          echo "<div class='alert-box success'>Bank statement deleted successfully...!</div>";
          echo "<script>window.location='" . $siteurl . "/staff/view-bankstatement';</script>";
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
              <label for="">Are your sure you want to delete this bank statement (<?php echo $checkRows['reference_number']; ?>) ?</label>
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