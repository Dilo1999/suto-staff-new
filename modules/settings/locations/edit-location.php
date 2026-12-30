<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Edit Showroom:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existAgentQuery = "SELECT * FROM locations WHERE id=:id LIMIT 1";
		$existlocationsql = $db->prepare($existAgentQuery);
		$existlocationsql->execute(array(':id' => $_GET['id']));
		$existAgentCount = $existlocationsql->rowCount();

		if ($existAgentCount == 0) {
			echo "<div class='alert-box alert'>Showroom Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {

				$name = ($_POST['name']);
				$location = ($_POST['location']);
				$address = ($_POST['address']);
				$contact = ($_POST['contact']);
				$email = ($_POST['email']);
				$status = ($_POST['status']);

				try {
					$sql = $db->prepare("UPDATE locations SET name=:name, location=:location, address=:address, contact=:contact, email=:email, status=:status WHERE id=:agent_id LIMIT 1");
					$sql->execute(array(
						':name' => $name,
						':location' => $location,
						':address' => $address,
						':contact' => $contact,
						':email' => $email,
						':status' => $status,
						':agent_id' => $_GET['id']
					));

					echo "<div class='alert-box succes'>Showroom Update Successful</div>";
					echo "<script>window.history.go(-2);</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existAgentRows = $existlocationsql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existAgentRows as $existAgentRows) {
	?>
				<form name="myForm" action="" method="post" onsubmit="return validateForm();">
					<div class="large-6 panel columns">
						<label for="">Showroom:</label>
						<input type="text" name="name" id="name" value="<?php echo $existAgentRows['name']; ?>">
					</div>
					<div class="large-6 panel columns">
						<label for="">Title:</label>
						<input type="text" name="location" id="location" value="<?php echo $existAgentRows['location']; ?>">
					</div>
					<div class="large-12 panel columns">
						<label for="">Address:</label>
						<input type="text" name="address" id="address" value="<?php echo $existAgentRows['address']; ?>">
					</div>
					<div class="large-6 panel columns">
						<label for="">Contact #:</label>
						<input type="text" name="contact" id="contact" value="<?php echo $existAgentRows['contact']; ?>">
					</div>
					<div class="large-6 panel columns">
						<label for="">Email:</label>
						<input type="text" name="email" id="email" value="<?php echo $existAgentRows['email']; ?>">
					</div>

					<div class="large-12 panel columns">
						<label for="">Status</label>
						<select name="status" id="status">
							<option value="1" <?php if ($existAgentRows['status'] == "1") {
													echo "selected";
												} ?>>Active</option>
							<option value="0" <?php if ($existAgentRows['status'] == "0") {
													echo "selected";
												} ?>>Deactive</option>
						</select>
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

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
	function validateForm() {
		var name = $("#name").val();
		var location = $("#location").val();
		var address = $("#address").val();
		var contact = $("#contact").val();
		var email = $("#email").val();

		if (name == '') {
			alert('Please enter showroom name...!');
			$("#name").focus();
			return false;
		} else if (location == '') {
			alert('Please enter showroom title...!');
			$("#location").focus();
			return false;
		} else if (address == '') {
			alert('Please enter address');
			$("#username").focus();
			return false;
		} else if (contact == '') {
			alert('Please enter showroom contact #');
			$("#contact").focus();
			return false;
		} else if (email == '') {
			alert('Please enter showroom contact email...!');
			$("#contact").focus();
			return false;
		} else {
			return true;
		}
	}
</script>