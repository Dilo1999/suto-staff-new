<?php
error_reporting(E_ALL);

if (isset($_GET['id'])) {
	$id = strip_tags($_GET['id']);
	$type = strip_tags($_GET['type']);


	ob_start();
	define('direct', 'true');



	include 'config.php';


	if ($type == "sms") {
		//date_default_timezone_get();

		$sql = "SELECT payment_date,type,amount, SUM(amount) as total from payments WHERE type IN('first', 'final', 'installment')
		AND DATE(payment_date)=CURDATE()";
		$q = $db->prepare($sql);
		$q->execute();
		$rows = $q->fetchAll(PDO::FETCH_ASSOC);
		$installment_total = "";
		foreach ($rows as $row) {

			$installment_total = $row['total'];
		}


		$sql = "SELECT payment_date,max_discount,type,amount, SUM(amount) as total from payments WHERE type IN('cash')
		AND DATE(payment_date)=CURDATE()";
		$q = $db->prepare($sql);
		$q->execute();
		$rows = $q->fetchAll(PDO::FETCH_ASSOC);
		$cash_total = "";
		foreach ($rows as $row) {

			$cash_total = $row['total'] - $row['max_discount'];
		}

		$total = $installment_total + $cash_total;


		$sql = "SELECT date, COUNT(*) as total from installments WHERE
		DATE(date)=CURDATE()";
		$q = $db->prepare($sql);
		$q->execute();
		$rows = $q->fetchAll(PDO::FETCH_ASSOC);
		$total_installments = "";
		foreach ($rows as $row) {

			$total_installments = $row['total'];
		}

		$sql = "SELECT payment_date,type, COUNT(*) as total from payments WHERE type IN('cash')
		AND DATE(payment_date)=CURDATE()";
		$q = $db->prepare($sql);
		$q->execute();
		$rows = $q->fetchAll(PDO::FETCH_ASSOC);
		$cash_customers = "";
		foreach ($rows as $row) {

			$cash_customers = $row['total'];
		}

		$sql = "SELECT status,date,type, COUNT(*) as total from members WHERE type='installment' AND
		 DATE(date)=CURDATE()";
		$q = $db->prepare($sql);
		$q->execute();
		$rows = $q->fetchAll(PDO::FETCH_ASSOC);
		$registered_customers = "";
		foreach ($rows as $row) {

			$registered_customers = $row['total'];
		}

		$date = date('Y-m-d H:i:s');

		include 'nexmo/NexmoMessage.php';

		// Step 1: Declare new NexmoMessage.
		$nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
		$msg = urldecode("TODAYS SALES " . $date . "%0AInstallment: " . $installment_total . "%0ACash Sales: " . $cash_total . " %0ATotal: " . $total . " %0ACash Sales: " . $cash_customers . " %0AInstallments: " . $total_installments . " %0ARegistered Customers: " . $registered_customers . "");




		$info = $nexmo_sms->sendText('+9607781514', 'Litus', $msg);

		// Step 3: Display an overview of the message
		echo $nexmo_sms->displayOverview($info);

		$info = $nexmo_sms->sendText('+9607935859', 'Litus', $msg);

		// Step 3: Display an overview of the message
		echo $nexmo_sms->displayOverview($info);

		// Step 2: Use sendText( $to, $from, $message ) method to send a message. 
		$info = $nexmo_sms->sendText('+9609998518', 'Litus', $msg);

		// Step 3: Display an overview of the message
		echo $nexmo_sms->displayOverview($info);
	}
}
