<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Edit User:</h3>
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

				$fullname = ($_POST['fullname']);
				$id_no = ($_POST['id_no']);
				$contact = ($_POST['contact']);
				$username = ($_POST['username']);
				$agent_id = (int) $_POST['agent_id'];
				$level = ($_POST['level']);
				$status = ($_POST['status']);

				try {
					$sql = $db->prepare("UPDATE sales_staff SET fullname=:fullname, id_no=:id_no, contact=:contact, username=:username, agent_id=:agent_id, level=:level, status=:status WHERE id=:staff_id LIMIT 1");
					$sql->execute(array(
						':fullname' => $fullname,
						':id_no' => $id_no,
						':contact' => $contact,
						':username' => $username,
						':agent_id' => $agent_id,
						':level' => $level,
						':status' => $status,
						':staff_id' => $_GET['id']
					));

					echo "<div class='alert-box succes'>Staff Update Successful</div>";
					echo "<script>window.history.go(-2);</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}


			$existStaffRows = $existStaffSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existStaffRows as $existStaffRows) {
	?>
				<form name="myForm" action="" method="post" onsubmit="return validateForm();">

					<div class="large-12 columns panel">
						<label for="">Showroom</label>
						<select name="agent_id" id="agent_id">
							<option value="">Select</option>
							<?php
							$agentQuery = "SELECT * FROM locations WHERE status=:status ORDER by name ASC";
							$locationsql = $db->prepare($agentQuery);
							$locationsql->execute(array(':status' => '1'));
							$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($agentRows as $agentRows) {
							?>
								<option value="<?php echo $agentRows['id']; ?>" <?php if ($agentRows['id'] == $existStaffRows['agent_id']) {
																					echo "selected";
																				} ?>>
									<?php echo $agentRows['name']; ?>
								</option>

							<?php
							}
							?>
						</select>
					</div>
					<div class="large-6 panel columns">
						<label for="">ID Card #:</label>
						<input type="text" name="id_no" id="id_no" value="<?php echo $existStaffRows['id_no']; ?>">
					</div>
					<div class="large-6 panel columns">
						<label for="">Contact #:</label>
						<input type="text" name="contact" id="contact" value="<?php echo $existStaffRows['contact']; ?>">
					</div>
					<div class="large-6 panel columns">
						<label for="">Full Name:</label>
						<input type="text" name="fullname" id="fullname" value="<?php echo $existStaffRows['fullname']; ?>">
					</div>
					<div class="large-6 panel columns">
						<label for="">User Name:</label>
						<input type="text" name="username" id="username" value="<?php echo $existStaffRows['username']; ?>">
					</div>

					<div class="large-6 panel columns">
						<label for="">Level</label>
						<select name="level" id="level">
							<option value="">Select</option>
							<option value="root" <?php if ($existStaffRows['level'] == "root") {
														echo "selected";
													} ?>>SuperAdmin</option>
							<option value="admin" <?php if ($existStaffRows['level'] == "admin") {
														echo "selected";
													} ?>>Admin</option>
							<option value="sales" <?php if ($existStaffRows['level'] == "sales") {
														echo "selected";
													} ?>>Sales</option>
							<option value="supervisor" <?php if ($existStaffRows['level'] == "supervisor") {
															echo "selected";
														} ?>>Supervisor</option>
							<option value="service" <?php if ($existStaffRows['level'] == "service") {
														echo "selected";
													} ?>>Service</option>
							<option value="finance" <?php if ($existStaffRows['level'] == "finance") {
														echo "selected";
													} ?>>Finance</option>
							<option value="recovery" <?php if ($existStaffRows['level'] == "recovery") {
															echo "selected";
														} ?>>Recovery</option>
						</select>
					</div>
					<div class="large-6 panel columns">
						<label for="">Status</label>
						<select name="status" id="status">
							<option value="1" <?php if ($existStaffRows['status'] == "1") {
													echo "selected";
												} ?>>Active</option>
							<option value="0" <?php if ($existStaffRows['status'] == "0") {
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
		var agent_id = $("#agent_id").val();
		var level = $("#level").val();
		var fullname = $("#fullname").val();
		var id_no = $("#id_no").val();
		var contact = $("#contact").val();
		var username = $("#username").val();
		var status = $("#status").val();

		if (agent_id == '') {
			alert('Please Select Showroom');
			return false;
		} else if (level == '') {
			alert('Please Select Level');
			return false;
		} else if (fullname == '') {
			alert('Please enter full name');
			$("#fullname").focus();
			return false;
		} else if (id_no == '') {
			alert('Please enter id card #');
			$("#id_no").focus();
			return false;
		} else if (contact == '') {
			alert('Please enter contact #');
			$("#contact").focus();
			return false;
		} else if (username == '') {
			alert('Please enter user name');
			$("#username").focus();
			return false;
		} else {
			return true;
		}
	}
</script>