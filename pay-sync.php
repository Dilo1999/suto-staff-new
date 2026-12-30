<?php
if (!defined('direct')) {
  die('Sorry');
}

include_once 'config.php';
include_once 'function_payments_sync.php';
?>


<div class="row">
    <?php if (isset($_GET['id'])) {
      syncCustomerPayments($db, $_GET['id']);
    } ?>

    <div class="large-12 panel columns">
      <span style="color:red;">Note: After payment <b>synchronize</b> is done, Please click back button to return to the previous page.</span>
      <hr>
      <button type="button" onclick="history.go(-1);" class="button highlight radius">Back</button>
    </div>
</div>
