<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Reset User Password:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existStaffQuery = "SELECT * FROM sales_staff WHERE id=:id LIMIT 1";
		$existStaffSql = $db->prepare($existStaffQuery);
		$existStaffSql->execute(array(':id' => $_GET['id']));
		$existStaffCount = $existStaffSql->rowCount();

		if ($existStaffCount == 0) {
			echo "<div class='alert-box alert'>Staff Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {

				$new_password = ($_POST['new_password']);
				$new_password = hash('sha256', $new_password);

				try {
					$sql = $db->prepare("UPDATE sales_staff SET password=:new_password WHERE id=:staff_id LIMIT 1");
					$sql->execute(array(
						':new_password' => $new_password,
						':staff_id' => $_GET['id']
					));

					echo "<div class='alert-box succes'>Password resetted successful</div>";
					echo "<script>window.history.go(-2);</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}
			$existStaffRows = $existStaffSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existStaffRows as $existStaffRows) {
	?>
				<form name="myForm" action="" method="post" onsubmit="return validateForm();">

					<div class="large-6 panel columns">
						<label for="">User Name:</label>
						<input type="text" name="username" id="username" value="<?php echo $existStaffRows['username']; ?>" readonly>
					</div>
					<div class="large-6 panel columns">
						<label for="">New Password:</label>
						<input type="text" name="new_password" id="new_password">
					</div>

					<div class=" large-12 columns">
						<div class="large-12 columns" id="info-box"></div>
						<div class="alert-box info radius">Reset password by: <?php echo $_SESSION['staffname']; ?></div>
						<div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
						<button type="submit" name="submit" class="button highlight radius">Reset</button>
					</div>

				</form>
	<?php
			}
		}
	}
	?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
	function validateForm() {
		var new_password = $("#new_password").val();

		if (new_password == '') {
			alert('Please enter new password');
			$("#new_password").focus();
			return false;
		} else {
			return true;
		}
	}
</script>