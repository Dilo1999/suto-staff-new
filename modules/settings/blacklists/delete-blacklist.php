<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
    <h3>Delete Annnual Fee:</h3>
    <?php
	if (isset($_GET['id'])) {
		$blacklistQuery = "SELECT * FROM blacklist_customers WHERE id=:id LIMIT 1";
		$blacklistSql = $db->prepare($blacklistQuery);
		$blacklistSql->execute(array(':id' => $_GET['id']));
		$blacklistCount = $blacklistSql->rowCount();

		if ($blacklistCount == 0) {
			echo "<div class='alert-box alert'>Blacklist Customer Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {
					$sql = $db->prepare("DELETE FROM blacklist_customers WHERE id=:id");
					$sql->execute(array(':id' => $_GET['id']));

					echo "<div class='alert-box succes'>Deleted Successfully</div>";
					echo "<script>window.location='" . $siteurl . "/staff/view-blacklist';</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$blacklistRows = $blacklistSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($blacklistRows as $blacklistRows) {                
                ?>

    <form name="myForm" action="" method="post">

        <div class="rows">
            <div class="large-12 panel columns">
                <span>Id Card # : <?php echo $blacklistRows['id_no']; ?></span><br>
                <span>Name : <?php echo $blacklistRows['fullname']; ?></span><br>
            </div>
        </div>
        <div class="rows">
            <div class="large-12 panel columns">
                <label for="">Are your sure you want to delete this blacklist customer ?</label>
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