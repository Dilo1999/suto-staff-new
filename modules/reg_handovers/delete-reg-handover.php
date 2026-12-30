<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h4>Delete Violation:</h4>
	<?php
	if (isset($_GET['id'])) {
		$existQuery = "SELECT * FROM reg_handovers WHERE reg_handover_id=:reg_handover_id LIMIT 1";
		$existSql = $db->prepare($existQuery);
		$existSql->execute(array(':reg_handover_id' => $_GET['id']));
		$existCount = $existSql->rowCount();

		if ($existCount == 0) {
			echo "<div class='alert-box alert'>Handover note not found</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {

					$sql = $db->prepare("DELETE FROM reg_handovers WHERE reg_handover_id=:reg_handover_id");
					$sql->execute(array(':reg_handover_id' => $_GET['id']));

					echo "<div class='alert-box succes'>Deleted Successfully</div>";
					echo "<script>window.location='" . $siteurl . "/staff/view-reg-handover';</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existRows = $existSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existRows as $existRows) {
	?>

				<form name="myForm" action="" method="post">

					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to delete this handover note ?</label>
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