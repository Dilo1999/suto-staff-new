<?php 

if(!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">


<?php 
if(isset($_GET['id'])) {
	$sql = "SELECT * FROM installments WHERE id=:id LIMIT 1";
	$q = $db->prepare($sql);
	$q->execute(array(':id' => $_GET['id']));
	$rows = $q->fetchAll(PDO::FETCH_ASSOC);

	foreach($rows as $row) {

		if(isset($_POST['submit'])) {

			try { 
			$sql = "UPDATE installments SET status=:status, confirmed=:confirmed, duration=:duration, first_payment=:first_payment, monthly_payment=:monthly_payment,
			next_due_date=:next_due_date, balance=:balance WHERE id=:id LIMIT 1";
			$q = $db->prepare($sql);
			$q->execute(
				array(
					':status' => $_POST['status'],
					':confirmed' => $_POST['confirmed'],
					':duration' => $_POST['duration'],
					':first_payment' => $_POST['first_payment'],
					':monthly_payment' => $_POST['monthly_payment'],
					':next_due_date' => $_POST['next_due_date'],
					':balance' => $_POST['balance'],
					':id' => $_GET['id']));
		}Catch(PDOException $e) {
			echo "<div class='alert-box alert'>".$e."</div>";
		}
		echo "<div class='alert-box success'>Installment Updated</div>";
		

		}

		?>


<h2>Edit Installments</h2>
<form action="" method="post">
	<label for="">Installment Duration:</label>
	<input type="text" name="duration" value="<?php echo $row['duration'];?>">
	<label for="">Advance Payment</label>
	<input type="text" name="first_payment" value="<?php echo $row['first_payment'];?>">
	<label for="">Monthly Payment</label>
	<input type="text" name="monthly_payment" value="<?php echo $row['monthly_payment'];?>">
	<label for="">Next Due Date</label>
	<input type="text" name="next_due_date" value="<?php echo $row['next_due_date'];?>">
	<label for="">Confirm Due Date:</label>
	<select name="confirmed" id="">
		<option value="<?php echo $row['confirmed'];?>"><?php echo $row['confirmed'];?></option>
		<option value="Confirmed">Confirmed</option>
	</select>
	<label for="">Balance</label>
	<input type="text" name="balance" value="<?php echo $row['balance'];?>">
	<label for="">Status:</label>
	<select name="status" id="">
		<option value="<?php echo $row['status'];?>"><?php echo $row['status'];?></option>
		<option value="complete">Completed</option>
		<option value="active">Active</option>
	</select>

	<button type="submit" name="submit" class="small success button">Update</button>
</form>

<?php 

}} 
?>
</div>