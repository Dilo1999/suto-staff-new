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
	<h3>Add Showroom:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$name = ($_POST['name']);
		$title = ($_POST['title']);
		$type = ($_POST['type']);
		
		$address = ($_POST['address']);
		$contact = ($_POST['contact']);
		$email = ($_POST['email']);
		$status = ($_POST['status']);

		if (empty($name)) {
			echo "<div class='alert-box alert'>Please enter showroom name...!</div>";
		} else if (empty($title)) {
			echo "<div class='alert-box alert'>Please enter showroom title...!</div>";
		} else if (empty($type)) {
			echo "<div class='alert-box alert'>Please enter showroom type...!</div>";
		} else if (empty($address)) {
			echo "<div class='alert-box alert'>Please enter address</div>";
		} else if (empty($contact)) {
			echo "<div class='alert-box alert'>Please enter contact #</div>";
		} else if (empty($email)) {
			echo "<div class='alert-box alert'>Please enter email</div>";
		} else {
			try {
				$staffQuery = "INSERT into locations(name, title, type, address, contact, email, status) VALUES (:name, :title, :type, :address, :contact, :email, :status)";
				$staffSql = $db->prepare($staffQuery);
				$staffSql->execute(array(
					':name' => $name,
					':title' => $title,
					':type'=> $type,
					':address' => $address,
					':contact' => $contact,
					':email' => $email,
					':status' => $status
				));

				echo "<div class='alert-box success'>Location Added Successfully</div>";
				echo "<script>window.history.go(-2);</script>";
			} catch (PDOException $e) {
				echo "<div class='alert-box alert'>" . $e . "</div>";
			}
		}
	}
	?>

	<form name="myForm" action="" method="post" onsubmit="return validateForm();">

        <div class="large-12 panel columns">
            
    		<div class="large-6 columns">
    			<label for="">Showroom Name:</label>
    			<input type="text" name="name" id="name">
    		</div>
    		<div class="large-6 columns">
    			<label for="">Title:</label>
    			<input type="text" name="title" id="title">
    		</div>
    		
    		<div class="large-12 columns">
    			<label for="">Address:</label>
    			<input type="text" name="address" id="address" />
    		</div>
    		
    		<div class="large-6 columns">
    			<label for="">Contact #:</label>
    			<input type="text" name="contact" id="contact">
    		</div>
    		<div class="large-6 columns">
    			<label for="">Email:</label>
    			<input type="text" name="email" id="email">
    		</div>
    		
    		<div class="large-6 columns">
    			<label for="">Type</label>
    			<select name="type" id="type">
    				<option value="showroom" selected>Showroom</option>
    				<option value="warehouse">Warehouse</option>
    				<option value="office">Office</option>
    			</select>
    		</div>
    		
    		<div class="large-6 columns">
    			<label for="">Status</label>
    			<select name="status" id="status">
    				<option value="1" selected>Active</option>
    				<option value="0">Deactive</option>
    			</select>
    		</div>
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
		var name = $("#name").val();
		var title = $("#title").val();
		var type = $("#type").val();
		var address = $("#address").val();
		var contact = $("#contact").val();
		var email = $("#email").val();

		if (name == '') {
			alert('Please enter showroom name...!');
			$("#name").focus();
			return false;
		} else if (title == '') {
			alert('Please enter showroom title...!');
			$("#title").focus();
			return false;
		} else if (type == '') {
			alert('Please select showroom type...!');
			$("#type").focus();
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