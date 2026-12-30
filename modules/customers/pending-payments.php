<?php
if (!defined('direct')) {
	die('Sorry No Direct Access');
}
?>

<div class="row">
	<div class="large-12 columns panel">
		<h3 class="">Due Payments</h3>
		<table class="large-12 columns">
			<thead>
				<tr>
					<td>Due Date:</td>
					<td>Customer:</td>
					<td>Fine Amount:</td>
					<td>Monthly Payment</td>
					<td>Logs</td>

				</tr>
			</thead>
			<?php
			$sql = "SELECT * FROM installments WHERE status !='complete' AND next_due_date <= NOW() 
			 ORDER by next_due_date ASC";
			$q = $db->prepare($sql);
			$q->execute();
			$row = $q->fetchAll(PDO::FETCH_ASSOC);
			foreach ($row as $row) {
				echo "<tr>";
				echo "<td>";
				if ($row['confirmed'] !== "") {
					echo "<span class='label success round'>" . $row['confirmed'] . "</span>";
				}
				echo $row['next_due_date'];
				echo "</td>";
				$query = "SELECT * FROM members WHERE id='" . $row['user'] . "' LIMIT 1";
				$qq = $db->prepare($query);
				$qq->execute();
				$row1 = $qq->fetchAll(PDO::FETCH_ASSOC);
				$user = "";
				foreach ($row1 as $row1) {
					$user = $row1['id'];

					echo "<td><a href='" . $siteurl . "customer/" . $row1['id'] . "'>" . $row1['fullname'] . " (" . $row1['contact_no'] . ") Type: " . $row1['customer_type'] . "</a></td>";
				}
				$fine_amount = count_days(strtotime($row['next_due_date']), strtotime(date('Y-m-d H:i:s')));
				$fine = $fine_amount * 50;
				$fine1[] = $fine_amount * 50;
				$d1 = new DateTime('' . $row['next_due_date'] . '');
				$today = date('Y-m-d H:i:s');
				$d2 = new DateTime($today);

				// @link http://www.php.net/manual/en/class.dateinterval.php
				$interval = $d2->diff($d1);

				$months = $interval->format('%m months');
				$total_due_months = $months * $row['monthly_payment'];
				if ($total_due_months == "0") {
					$total_due_months = $row['monthly_payment'];
				}

				$ar_total[] = $total_due_months;


				echo "<td><span class='label alert'>" . $fine . "</span></td>";
				$month[] = $row['monthly_payment'];
				echo "<td>" . $row['monthly_payment'] . " / " . $total_due_months . "</td>";

				$count = "SELECT COUNT(*) as total FROM payment_logs WHERE payment_date='" . $row['next_due_date'] . "' AND
						user='" . $user . "'";
				$qqq = $db->prepare($count);
				$qqq->execute();
				$countR = $qqq->fetchAll(PDO::FETCH_ASSOC);
				$total = "";
				foreach ($countR as $C) {
					$total = $C['total'];
				}
				echo "<td><a href='" . $siteurl . "api.php?type=payment-log&id=" . $user . "&date=" . $row['next_due_date'] . "' class='small payments alert radius label'>
							" . $total . "
						</a>
								<a href='" . $siteurl . "api.php?type=update-log&id=" . $user . "&date=" . $row['next_due_date'] . "' class='tiny payments success button'>Update</a>
						</td>";
				echo "</tr>";
			}

			?>
		</table>

		<?php
		echo "<h2>Fine Total:" . array_sum($fine1) . "</h2>";
		echo "<h2>Monthly Payments Due:" . array_sum($ar_total) . "</h2>";
		?>
	</div>
</div>

<script>
	function updatelog() {


		var id = $("#paymentuser").val();
		var date = $("#paymentdate").val();
		var status = $("#paymentstatus").val();

		if (status == '') {
			alert('Please enter status and save');
			return false;
		} else {

			$.get("<?php echo $siteurl; ?>api.php?type=save-log&id=" + id + "&date=" + date + "&status=" + status + "", function(data) {

				$("#paymentResult").html(data);
			});
		}

	}
</script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script>
	$("a.payments").colorbox();
</script>