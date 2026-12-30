<div class="large-12 columns">

	<?php
	if (!defined('direct')) {
		die('Sorry page not found');
	}

	if (isset($_POST['submit']) && $_POST['key'] == $_SESSION['key']) {
		include 'nexmo/NexmoMessage.php';

		$to = $_POST['to'];
		$message = $_POST['message'];
		$message = urldecode($message);

		// Step 1: Declare new NexmoMessage.
		$nexmo_sms = new NexmoMessage('df96ab40', '1672536f');

		//$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

		// Step 2: Use sendText( $to, $from, $message ) method to send a message. 
		$info = $nexmo_sms->sendText('+960' . $to . '', 'Litus', $message);

		// Step 3: Display an overview of the message
		echo $nexmo_sms->displayOverview($info);

		$sql = "INSERT into sms_logs(taken_by,rec,message,date) VALUES(:taken_by,:rec,:message,:date)";
		$q = $db->prepare($sql);
		$q->execute(array(
			':taken_by' => $_SESSION['staffname'],
			':rec' => $to,
			':message' => $message,
			':date' => date('Y-m-d H:i:s')
		));
	} else {
	}
	$_SESSION['key'] = mt_rand(1, 1000);
	?>


	<div class="large-6 columns">


		<h1>Send SMS</h1>
		<form action="" method="post">
			<input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
			<label for="">Sender Name:</label>
			<input type="text" value="Litus" readonly="true" name="from">
			<label for="">Reciever Number: (example: 9998518)</label>
			<input type="text" name="to">
			<label for="">Message:</label>
			<textarea name="message" id="" cols="30" rows="10"></textarea>
			<button type="submit" name="submit" class="button small success">SEND</button>
		</form>

	</div>

	<div class="large-6 columns">
		<h1>SMS Logs</h1>
		<?php
		$sql = "SELECT * FROM sms_logs ORDER by id DESC LIMIT 20";
		$q = $db->prepare($sql);
		$q->execute();
		$rows = $q->fetchAll(PDO::FETCH_ASSOC);
		foreach ($rows as $row) {
		?>
			<div class="panel callout">
				<p>Sender: <?php echo $row['taken_by']; ?> Date: <?php echo $row['date']; ?></p>
				<p>To: <?php echo $row['rec']; ?></p>
				<p><?php echo $row['message']; ?></p>
			</div>
		<?php
		}
		?>
	</div>

</div>