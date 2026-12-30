<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>ADD DEPOSIT ACCOUNT:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$depositaccount_Name = $_POST['depositaccount_Name'];
		$is_Active = isset($_POST['is_Active']) ? 1 : 0;

		try {
			$checkQuery = "SELECT * FROM deposit_accounts WHERE depositaccount_Name=:depositaccount_Name";
			$checkSql = $db->prepare($checkQuery);
			$checkSql->execute(array(':depositaccount_Name' => $depositaccount_Name));
			$checkCount = $checkSql->rowCount();

			if ($checkCount > 0) {
				echo "<div class='alert-box alert'>Error...! " . $checkCount . " deposit account already exists({$depositaccount_Name})...!</div>";
			} else {

				echo "{$depositaccount_Name} | {$is_Active}";

				$insertQuery = "INSERT INTO deposit_accounts(depositaccount_Name, is_Active, is_Default, created_Date, created_By) VALUES (:depositaccount_Name, :is_Active, :is_Default, :created_Date, :created_By)";
				$insertSql = $db->prepare($insertQuery);
				$insertSql->execute(array(
					':depositaccount_Name' => $depositaccount_Name,
					':is_Active' => $is_Active,
					':is_Default' => 'false',
					':created_Date' => date("Y-m-d H:i:s"),
					':created_By' => $_SESSION['staffname']
				));

				echo "<div class='alert-box success'>Account added successfully</div>";
				echo "<script>window.location='" . $siteurl . "/staff/view-depositaccount';</script>";
			}
		} catch (PDOException $e) {
			echo "<div class='alert-box alert'>" . $e . "</div>";
		}
	}
	?>

	<form name="myForm" action="" method="post" onsubmit="return validateForm();">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 panel columns">
			<div class="large-12 columns">
				<label for="">Account Name:</label>
				<input type="text" name="depositaccount_Name" id="depositaccount_Name">
			</div>
			<div class="large-12 columns">
				<label for="">Is Active?:</label>
				<input type="checkbox" name="is_Active" id="is_Active" checked>
			</div>
		</div>

		<div class="rows">
			<div class="large-12 panel columns">
				<button type="submit" name="submit" class="button">Submit</button>
			</div>
		</div>
	</form>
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