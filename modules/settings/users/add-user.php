<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<style>
	input.checkbox {
		display: inline-block;
	}
</style>

<div class="row">
	<h3>Add User:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$fullname = ($_POST['fullname']);
		$id_no = ($_POST['id_no']);
		$contact = ($_POST['contact']);
		$username = ($_POST['username']);
		$password = ($_POST['password']);
		$password = hash('sha256', $password);
		$agent_id = (int) $_POST['agent_id'];
		$level = ($_POST['level']);
		$status = ($_POST['status']);

		if (empty($fullname)) {
			echo "<div class='alert-box alert'>Please Enter Name</div>";
		} else if (empty($id_no)) {
			echo "<div class='alert-box alert'>Please Enter ID Card #</div>";
		} else if (empty($contact)) {
			echo "<div class='alert-box alert'>Please Enter Contact #</div>";
		} else if (empty($agent_id)) {
			echo "<div class='alert-box alert'>Please Select Showroom</div>";
		} else if (empty($level)) {
			echo "<div class='alert-box alert'>Please Select Role</div>";
		} else if (empty($username)) {
			echo "<div class='alert-box alert'>Please Enter UserName</div>";
		} else if (empty($password)) {
			echo "<div class='alert-box alert'>Please Enter Password</div>";
		} else {

			try {
				$staffQuery = "INSERT into sales_staff(fullname, id_no, contact, username, password, agent_id, level, status) VALUES (:fullname, :id_no, :contact, :username, :password, :agent_id, :level, :status)";
				$staffSql = $db->prepare($staffQuery);
				$staffSql->execute(array(
					':fullname' => $fullname,
					':id_no' => $id_no,
					':contact' => $contact,
					':username' => $username,
					':password' => $password,
					':agent_id' => $agent_id,
					':level' => $level,
					':status' => $status
				));

				echo "<div class='alert-box success'>Staff Added Successfully</div>";
				echo "<script>window.history.go(-2);</script>";
			} catch (PDOException $e) {
				echo "<div class='alert-box alert'>" . $e . "</div>";
			}
		}
	}

	if (isset($_POST['reset'])) {
		echo "<script>window.location='" . $siteurl . "/staff/view-users';</script>";
	}
	?>

	<form name="myForm" action="" method="post" onsubmit="return validateForm();">
		<div class="large-12 columns panel">
			<label for="">Showroom</label>
			<select name="agent_id" id="agent_id">
				<option value="" selected>Select</option>
				<?php
				$agentQuery = "SELECT * FROM locations WHERE status=:status AND type IN ('showroom', 'office') ORDER by name ASC";
				$locationsql = $db->prepare($agentQuery);
				$locationsql->execute(array(':status' => '1'));
				$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);

				foreach ($agentRows as $agentRows) {
				?>
					<option value="<?php echo $agentRows['id']; ?>"><?php echo $agentRows['name']; ?></option>
				<?php
				}
				?>
			</select>
		</div>
		<div class="large-6 panel columns">
			<label for="">ID Card #:</label>
			<input type="text" name="id_no" id="id_no">
		</div>
		<div class="large-6 panel columns">
			<label for="">Contact #:</label>
			<input type="text" name="contact" id="contact">
		</div>
		<div class="large-12 panel columns">
			<label for="">Full Name:</label>
			<input type="text" name="fullname" id="fullname" />
		</div>
		<div class="large-6 panel columns">
			<label for="">User Name:</label>
			<input type="text" name="username" id="username">
		</div>
		<div class="large-6 panel columns">
			<label for="">Password:</label>
			<input type="text" name="password" id="password">
		</div>
		<div class="large-6 panel columns">
			<label for="">Level</label>
			<select name="level" id="level">
				<option value="" selected>Select</option>
				<option value="root">SuperAdmin</option>
				<option value="admin">Admin</option>
				<option value="sales">Sales</option>
				<option value="supervisor">Supervisor</option>
				<option value="service">Service</option>
				<option value="finance">Finance</option>
				<option value="recovery">Recovery</option>
			</select>
		</div>
		<div class="large-6 panel columns">
			<label for="">Status</label>
			<select name="status" id="status">
				<option value="1" selected>Active</option>
				<option value="0">Deactive</option>
			</select>
		</div>

		<div class="rows">
			<div class="large-12 panel columns">
				<button type="submit" name="submit" class="button">Submit</button>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript">
	function validateForm() {
		var agent_id = $("#agent_id").val();
		var level = $("#level").val();
		var fullname = $("#fullname").val();
		var id_no = $("#id_no").val();
		var contact = $("#contact").val();
		var username = $("#username").val();
		var password = $("#password").val();
		var status = $("#status").val();
		console.log(status);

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
		} else if (password == '') {
			alert('Please enter password');
			$("#password").focus();
			return false;
		} else {
			return true;
		}
	}
</script>