<?php
if (!defined('direct')) {
  die('Sorry');
}
?>
<div class="row">

  <?php
  if (isset($_GET['id'])) {

    $checkQuery = "SELECT * FROM denominations WHERE denomination_Id=:denomination_Id LIMIT 1";
    $checkSql = $db->prepare($checkQuery);
    $checkSql->execute(array(':denomination_Id' => $_GET['id']));
    $checkCount = $checkSql->rowCount();
    if ($checkCount == 0) {
      echo "<div class='alert-box alert'>Denomination Not Found</div>";
    } else {

      if (isset($_POST['submit'])) {

        try {

          $deleteSql = $db->prepare("DELETE FROM denominations WHERE denomination_Id=:denomination_Id");
          $deleteSql->execute(array(':denomination_Id' => $_GET['id']));

          echo "<div class='alert-box success'>Denomination deleted successfully...!</div>";
          echo "<script>window.location='" . $siteurl . "/staff/view-denomination';</script>";
        } catch (PDOException $e) {
          echo "<div class='alert-box alert'>" . $e . "</div>";
        }
      }

  ?>

      <h3>Delete Denomination</h3>
      <form name="myForm" action="" method="post">
        <div class="rows">
          <div class="large-12 panel columns">
            <label for="">Are your sure you want to delete this denomination ?</label>
            <hr>
            <button type="submit" name="submit" class="button alert">Delete</button>
          </div>
        </div>
      </form>

  <?php
    }
  }
  ?>
</div>