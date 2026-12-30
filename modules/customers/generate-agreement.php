<?php 
	if(!defined('direct')) {
	die();
	}

	if(isset($_GET['id'])) {
		$sql = "SELECT * FROM members WHERE id='".$_GET['id']."' LIMIT 1";
		$q = $db->prepare($sql);
		$q->execute();
		$rowCount = $q->rowCount();
		$CustomerId = "";
		$Product = "";
		$Balance = "";
		$GuarantorId = "";
		$Duration = "";
		$Advance = "";
		$User = "";
		$monthly_payment = "";
		if($rowCount ==0){ 
			echo "<div class='label alert'>Please Select a Valid Customer</div>";
		}
		else {
			echo "<h2>Generate Agreement</h2>";
			$rows = $q->fetchAll(PDO::FETCH_ASSOC);
			foreach($rows as $row) {
				$User = $row['id'];
				$CustomerId = $row['id_no'];
				$GuarantorId = $row['guarantor_id'];
				echo "<h1>".$row['fullname']."</h1>";

				$sql2 = "SELECT * FROM installments WHERE user='".$row['id']."' LIMIT 1";
				$qq = $db->prepare($sql2);
				$qq->execute();
				$row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
				foreach($row1 as $row1) {
					$monthly_payment = $row1['monthly_payment'];
					$Advance = $row1['first_payment'];
					$Duration = $row1['duration'];
				
					$Product = $row1['product_id'];
					$Balance =$row1['balance'];

				}
			}
		}
		?>
		<style>
		.text {

width: 224px;
padding: 3px 5px;
border: 1px solid #bebebe;
font: 13px/15px "MV Faseyha","MV Waheed";
color: #808080;
margin: 0;
height: 22px;
background: none;
direction: rtl;
text-align: right;
}</style>
<script src="<?php echo $siteurl;?>javascripts/unicodehandler-2.0.js"></script>
		<div class="large-7 large-centered columns panel">
			<?php 
			if(isset($_POST['submit'])) {
				$sql = "INSERT into agreements(user,product_id,taken_by,name,id_card,permanent_addr,
					current_addr,advance,duration,balance,g_name,g_current_addr,g_permanent_addr,g_id,r_number,monthly)
VALUES(:user,:product,:taken_by,:name,:id_card,:permanent_addr,:current_addr,:advance,:duration,:balance,:g_name,:g_current_addr,:g_permanent_addr,
:g_id,:r_number,:monthly_payment)";
$q = $db->prepare($sql);
$q->execute(array(
	':user' => $_POST['user'],
	':product' => $_POST['product'],
	':taken_by' => $_SESSION['staff_id'],
	':name' => $_POST['name'],
	':id_card' => $_POST['c_id'],
	':permanent_addr' => $_POST['permanent_addr'],
	':current_addr' => $_POST['current_addr'],
	':advance' => $_POST['advance'],
	':duration' => $_POST['duration'],
	':balance' => $_POST['balance'],
	':g_name' => $_POST['g_name'],
	':g_current_addr' => $_POST['g_current_addr'],
	':g_permanent_addr' => $_POST['g_permanent_addr'],
	':g_id' => $_POST['g_id'],
':r_number' => $_POST['r_number'],
':monthly_payment' => $_POST['monthly_payment']));
$inserId = $db->lastInsertId();
echo $inserId;

			}
			?>
					<?php 
				$sql = "SELECT * FROM agreements WHERE user='".$_GET['id']."' LIMIT 1";
				$q = $db->prepare($sql);
				$q->execute();
				$rowCount = $q->rowCount();
				
				if($rowCount == 1) {

					echo "<a class='button'>Print Agreement</a> <a class='button'>Print Guarantor Form</a>";
				}
				else { ?>
			<form action="" method="post">
		

				<input type="hidden" name="product" value="<?php echo $Product;?>">
				<input type="hidden" name="balance" value="<?php echo $Balance;?>">
				<input type="hidden" name="duration" value="<?php echo $Duration;?>">
				<input type="hidden" name="advance" value="<?php echo $Advance;?>">
				<input type="hidden" name="user" value="<?php echo $User;?>">
				<input type="hidden" name="monthly_payment" value="<?php echo $monthly_payment;?>">
		<label for="">Name</label>
		<input type="text" class="text" name="name" onkeypress="return juk_HandleKeyPress(event);">
		<label for="">Permanent Address:</label>
		<input type="text" class="text" name="permanent_addr" onkeypress="return juk_HandleKeyPress(event);">
		<label for="">Current address:</label>
		<input type="text" class="text" name="current_addr" onkeypress="return juk_HandleKeyPress(event);">
		<label for="">Id Card No:</label>
		<input type="text" name="c_id" value="<?php echo $CustomerId;?>">
		<label for="">Cycle Registration Number:</label>
		<input type="text" name="r_number">
		<hr />
		<label for="">Guarantor Name:</label>
		<input type="text" class="text" name="g_name" onkeypress="return juk_HandleKeyPress(event);" />
		<label for="">Guarantor Id Card:</label>
		<input type="text" name="g_id" value="<?php echo $GuarantorId;?>">
		<label for="">Current Address</label>
		<input type="text" class="text" name="g_current_addr" onkeypress="return juk_HandleKeyPress(event);" />
		<label for="">Permanent Address:</label>
		<input type="text" class="text" name="g_permanent_addr" onkeypress="return juk_HandleKeyPress(event);" />
		<button class="button small success" name="submit">Submit</button>
			</form>
			<?php } ?>
		</div>

		<?php 

	}

	else {

	}
?>