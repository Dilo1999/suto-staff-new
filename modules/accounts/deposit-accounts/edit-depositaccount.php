<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>EDIT DEPOSIT ACCOUNT:</h3>
	<?php
	if (isset($_GET['id'])) {
		$stateQuery = "SELECT * FROM deposit_accounts WHERE depositaccount_Id=:depositaccount_Id LIMIT 1";
		$stateSql = $db->prepare($stateQuery);
		$stateSql->execute(array(':depositaccount_Id' => $_GET['id']));
		$stateCount = $stateSql->rowCount();

		if ($stateCount == 0) {
			echo "<div class='alert-box alert'>Deposit account not found...!</div>";
		} else {

			if (isset($_POST['submit'])) {

				$old_depositaccount_Name = $_POST['old_depositaccount_Name'];
				$depositaccount_Name = $_POST['depositaccount_Name'];
				$is_Active = isset($_POST['is_Active']) ? 1 : 0;

				try {


					$checkQuery = "SELECT * FROM deposit_accounts WHERE depositaccount_Name=:depositaccount_Name AND depositaccount_Name!=:old_depositaccount_Name";
					$checkSql = $db->prepare($checkQuery);
					$checkSql->execute(array(':depositaccount_Name' => $depositaccount_Name, ':old_depositaccount_Name' => $old_depositaccount_Name));
					$checkCount = $checkSql->rowCount();

					if ($checkCount > 0) {
						echo "<div class='alert-box alert'>Error...! " . $checkCount . " deposit account already exists({$depositaccount_Name})...!</div>";
					} else {

						$updateQuery = "UPDATE deposit_accounts SET depositaccount_Name=:depositaccount_Name, is_Active=:is_Active WHERE depositaccount_Id=:depositaccount_Id LIMIT 1";
						$updateSql = $db->prepare($updateQuery);
						$updateSql->execute(array(
							':depositaccount_Name' => $depositaccount_Name,
							':is_Active' => $is_Active,
							':depositaccount_Id' => $_GET['id']
						));

						echo "<div class='alert-box success'>Account edited successfully</div>";
						echo "<script>window.location='" . $siteurl . "/staff/view-depositaccount';</script>";
					}
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$stateRows = $stateSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($stateRows as $stateRows) {
	?>
				<form name="myForm" action="" method="post" onsubmit="return validateForm();">
					<div class='large-12 columns' id="info-box"></div>
					<input type="hidden" name="old_depositaccount_Name" id="old_depositaccount_Name" value="<?php echo $stateRows['depositaccount_Name']; ?>">

					<div class="large-12 panel columns">
						<div class="large-12 columns">
							<label for="">Account Name:</label>
							<input type="text" name="depositaccount_Name" id="depositaccount_Name" value="<?php echo $stateRows['depositaccount_Name']; ?>">
						</div>
						<div class="large-12 columns">
							<label for="">Is Active?:</label>
							<input type="checkbox" name="is_Active" id="is_Active" <?php if ($stateRows['is_Active'] == 1) {
																						echo "checked='checked'";
																					} ?>>
						</div>
					</div>

					<div class="rows">
						<div class="large-12 panel columns">
							<button type="submit" name="submit" class="button">Submit</button>
						</div>
					</div>
				</form>


	<?php


			}
		}
	}

	?>


</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<script type="text/javascript">
	function validateForm() {
		var depositaccount_Name = $("#depositaccount_Name").val();

		if (depositaccount_Name == "") {
			$("#info-box").empty().addClass("info-box").html("<span>Please enter account name...!</span>");
			return false;
		} else {
			return true;
		}
	}
</script>