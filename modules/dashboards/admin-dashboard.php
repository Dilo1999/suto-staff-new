<?php
if (!defined('direct')) {
	die('sorry');
}
?>
<div class="large-12 columns">
	<h1 class="large-12 columns">ADMIN DASHBOARD</h1>
	<hr>

	<div class="columns">
		<table class='large-12 columns' style='padding-left: 10px; padding-right: 10px;' id='datatable'>
			<thead>
				<tr>
					<td>Date</td>
					<td>Receipt #</td>
					<td>Model</td>
					<td>Reg #</td>
					<td>Mode</td>
					<td>Referance #</td>
					<td>Amount</td>
					<td>Taken by</td>
				</tr>
			</thead>
			<?php
			$paymentQuery = "SELECT * FROM payments WHERE amount > 0 AND payment_date =:today AND agent_id=:agent_id ORDER BY payment_date DESC";
			$paymentSql = $db->prepare($paymentQuery);
			$paymentSql->execute(array(':today' => date('Y-m-d H:i:s'), ':agent_id' => $_SESSION['agent_id']));
			$paymentRows = $paymentSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($paymentRows as $paymentRows) {
				echo "<tr>";
				echo "<td>" . $paymentRows['payment_date'] . "</td>";
				echo "<td>" . $paymentRows['id'] . "</td>";

				switch (strip_tags($paymentRows['type'])) {
					case 'final':
						$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
						$installmentSql = $db->prepare($installmentQuery);
						$installmentSql->execute();
						$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);

						foreach ($installmentRows as $installmentRows) {

							$membersQuery = "SELECT * FROM members WHERE id='" . $installmentRows['user'] . "' LIMIT 1";
							$membersSql = $db->prepare($membersQuery);
							$membersSql->execute();
							$membersRows = $membersSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($membersRows as $membersRows) {
								$productQuery = "SELECT * FROM products WHERE id='" . $membersRows['product'] . "' LIMIT 1";
								$productSql = $db->prepare($productQuery);
								$productSql->execute();
								$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

								foreach ($productRows as $productRows) {
									echo "<td>" . $productRows['name'] . "</td>";
									echo "<td>" . $productRows['registration_number'] . "</td>";
								}
							}
						}
						break;

					case 'installment':
						$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
						$installmentSql = $db->prepare($installmentQuery);
						$installmentSql->execute();
						$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);

						foreach ($installmentRows as $installmentRows) {
							$membersQuery = "SELECT * FROM members WHERE id='" . $installmentRows['user'] . "' LIMIT 1";
							$membersSql = $db->prepare($membersQuery);
							$membersSql->execute();
							$membersRows = $membersSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($membersRows as $membersRows) {
								$productQuery = "SELECT * FROM products WHERE id='" . $membersRows['product'] . "' LIMIT 1";
								$productSql = $db->prepare($productQuery);
								$productSql->execute();
								$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

								foreach ($productRows as $productRows) {
									echo "<td>" . $productRows['name'] . "</td>";
									echo "<td>" . $productRows['registration_number'] . "</td>";
								}
							}
						}
						break;

					case 'first':
						$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
						$installmentSql = $db->prepare($installmentQuery);
						$installmentSql->execute();
						$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);

						foreach ($installmentRows as $installmentRows) {
							$membersQuery = "SELECT * FROM members WHERE id='" . $installmentRows['user'] . "' LIMIT 1";
							$membersSql = $db->prepare($membersQuery);
							$membersSql->execute();
							$membersRows = $membersSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($membersRows as $membersRows) {
								$productQuery = "SELECT * FROM products WHERE id='" . $membersRows['product'] . "' LIMIT 1";
								$productSql = $db->prepare($productQuery);
								$productSql->execute();
								$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

								foreach ($productRows as $productRows) {
									echo "<td>" . $productRows['name'] . "</td>";
									echo "<td>" . $productRows['registration_number'] . "</td>";
								}
							}
						}
						break;

					case 'fine':
						$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
						$installmentSql = $db->prepare($installmentQuery);
						$installmentSql->execute();
						$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);

						foreach ($installmentRows as $installmentRows) {
							$membersQuery = "SELECT * FROM members WHERE id='" . $installmentRows['user'] . "' LIMIT 1";
							$membersSql = $db->prepare($membersQuery);
							$membersSql->execute();
							$membersRows = $membersSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($membersRows as $membersRows) {
								$productQuery = "SELECT * FROM products WHERE id='" . $membersRows['product'] . "' LIMIT 1";
								$productSql = $db->prepare($productQuery);
								$productSql->execute();
								$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

								foreach ($productRows as $productRows) {
									echo "<td>" . $productRows['name'] . "</td>";
									echo "<td>" . $productRows['registration_number'] . "</td>";
								}
							}
						}
						break;

					case 'cash':
						$productQuery = "SELECT * FROM products WHERE id='" . $paymentRows['product'] . "' LIMIT 1";
						$productSql = $db->prepare($productQuery);
						$productSql->execute();
						$productRow = $productSql->fetchAll(PDO::FETCH_ASSOC);

						foreach ($productRow as $productRow) {
							echo "<td>" . $productRows['name'] . "</td>";
							echo "<td>" . $productRow['registration_number'] . "</td>";
						}
						break;
				}

				echo "<td>" . $paymentRows['method'] . "</td>";
				echo "<td>" . $paymentRows['referenceNumber'] . "</td>";
				echo "<td>" . $paymentRows['amount'] . "</td>";

				$staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
				$staffSql = $db->prepare($staffQuery);
				$staffSql->execute();
				$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);

				foreach ($staffRows as $staffRows) {
					echo "<td>" . $staffRows['fullname'] . "</td>";
				}
				echo "</tr>";
			}
			?>
		</table>
	</div>
	<script type="text/javascript">

	</script>

</div>