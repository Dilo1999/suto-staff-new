<?php 

if(!defined('direct')) {
	die();
}


if(isset($_POST['submit'])) {
		$Passwd = strip_tags($_POST['Passwd']);
		$Passwd  = hash('sha256', $Passwd);
try{
		$sql = "UPDATE sales_staff SET password=:password WHERE id=:id LIMIT 1";
		$q = $db->prepare($sql);
		$q->execute(array(
			':password' => $Passwd,
			':id' => $_SESSION['staff_id']));
	}Catch(PdoException $e) {
		echo "".$e."";
	}

	echo "<div class='alert-box alert'>Password Changed!</div>";


}
 ?>
 <div class="row">
 	<h1>Change Password</h1>

 	<form action="" method="post">
 		<label for="">New Password:</label>
 		<input type="password" name="Passwd">
 		<button type="submit" name="submit" class="small button">Change</button>
 	</form>
 </div>