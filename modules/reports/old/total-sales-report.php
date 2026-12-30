<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h5>TOTAL COLLECTION REPORT</h5>
	<div class="large-12 columns panel">
		<form action="" method="post">
			<div class="large-6 columns">
				<label for="">From Date:</label>
				<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
				<label for="">To Date:</label>
				<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
			</div>
			<div class="large-6 columns">
				<button name="submit" class="button small warning" type="submit">Generate</button>
				<button type="button" class="button small success" id="export_button">Export</button>
			</div>

		</form>
	</div>

	<?php
	if (isset($_POST['submit'])) {

		echo "<div class='large-12 columns'>";
		echo "<table class='display nowrap' style='width:100%;' id='example'>";
		echo "<thead>";
		echo "<tr>";
		echo "<td>Date</td>			
			<td>Receipt #</td>			
			<td>Type</td>			
			<td>Location</td>
      		<td>Model</td>
      		<td>Reg #</td>
      		<td>Customer</td>
      		<td>Sale</td>
      		<td>max_discount</td>
      		<td>Amount</td>
      		<td>Taken by</td>
      		<td>Team</td>
      		<td>Referral</td>
      		</tr></thead>";

		$paymentQuery = "SELECT * FROM payments WHERE amount > 0 AND payment_date BETWEEN :from_date AND :to_date ORDER by type ASC, payment_date DESC";
		$paymentSql = $db->prepare($paymentQuery);
		$paymentSql->execute(array(':from_date' => $_POST['from_date'],	':to_date' => $_POST['to_date']));
		$paymentRows = $paymentSql->fetchAll(PDO::FETCH_ASSOC);

		foreach ($paymentRows as $paymentRows) {

			switch (strip_tags($paymentRows['type'])) {

				case 'final':
					echo "<tr>";
					echo "<td>" . $paymentRows['payment_date'] . "</td>";
					echo "<td>" . $paymentRows['id'] . "</td>";
					echo "<td><span class='label black'>Final</span></td>";

					$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
					$installmentSql = $db->prepare($installmentQuery);
					$installmentSql->execute();
					$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
					foreach ($installmentRows as $installmentRows) {

						$agentQuery = "SELECT * FROM locations WHERE id='" . $paymentRows['agent_id'] . "' LIMIT 1";
						$locationsql = $db->prepare($agentQuery);
						$locationsql->execute();
						$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
						foreach ($agentRows as $agentRows) {
							echo "<td>" . $agentRows['name'] . "</td>";
						}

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
							echo "<td>{$membersRows['fullname']} - {$membersRows['id_no']} - {$membersRows['contact_no']}</td>";

							$saleAmount = $paymentRows['amount'];
							$max_discount = $paymentRows['max_discount'];
							$amount = $saleAmount - $max_discount;

							echo "<td style='text-align:right;'>" . number_format($saleAmount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($max_discount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($amount, 2) . "</td>";

							$staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
							$staffSql = $db->prepare($staffQuery);
							$staffSql->execute();
							$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
							foreach ($staffRows as $staffRows) {
								echo "<td>" . $staffRows['fullname'] . "</td>";
							}

							echo "<td>" . $membersRows['team_name'] . "</td>";
							echo "<td>" . $membersRows['staff_referral'] . "</td>";
						}
					}
					echo "</tr>";
					break;

				case 'installment':
					echo "<tr>";
					echo "<td>" . $paymentRows['payment_date'] . "</td>";
					echo "<td>" . $paymentRows['id'] . "</td>";
					echo "<td><span class='label alert'>Installment</span></td>";

					$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
					$installmentSql = $db->prepare($installmentQuery);
					$installmentSql->execute();
					$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
					foreach ($installmentRows as $installmentRows) {

						$agentQuery = "SELECT * FROM locations WHERE id='" . $paymentRows['agent_id'] . "' LIMIT 1";
						$locationsql = $db->prepare($agentQuery);
						$locationsql->execute();
						$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
						foreach ($agentRows as $agentRows) {
							echo "<td>" . $agentRows['name'] . "</td>";
						}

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
							echo "<td>{$membersRows['fullname']} - {$membersRows['id_no']} - {$membersRows['contact_no']}</td>";

							$saleAmount = $paymentRows['amount'];
							$max_discount = $paymentRows['max_discount'];
							$amount = $saleAmount - $max_discount;

							echo "<td style='text-align:right;'>" . number_format($saleAmount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($max_discount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($amount, 2) . "</td>";

							$staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
							$staffSql = $db->prepare($staffQuery);
							$staffSql->execute();
							$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
							foreach ($staffRows as $staffRows) {
								echo "<td>" . $staffRows['fullname'] . "</td>";
							}

							echo "<td>" . $membersRows['team_name'] . "</td>";
							echo "<td>" . $membersRows['staff_referral'] . "</td>";
						}
					}
					echo "</tr>";
					break;

				case 'first':
					echo "<tr>";
					echo "<td>" . $paymentRows['payment_date'] . "</td>";
					echo "<td>" . $paymentRows['id'] . "</td>";
					echo "<td><span class='label blue'>First</span></td>";

					$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
					$installmentSql = $db->prepare($installmentQuery);
					$installmentSql->execute();
					$installmentCount = $installmentSql->rowCount();
					if ($installmentCount > 0) {
						$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
						foreach ($installmentRows as $installmentRows) {

							$agentQuery = "SELECT * FROM locations WHERE id='" . $paymentRows['agent_id'] . "' LIMIT 1";
							$locationsql = $db->prepare($agentQuery);
							$locationsql->execute();
							$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
							foreach ($agentRows as $agentRows) {
								echo "<td>" . $agentRows['name'] . "</td>";
							}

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
								echo "<td>{$membersRows['fullname']} - {$membersRows['id_no']} - {$membersRows['contact_no']}</td>";

								$saleAmount = $paymentRows['amount'];
								$max_discount = $paymentRows['max_discount'];
								$amount = $saleAmount - $max_discount;

								echo "<td style='text-align:right;'>" . number_format($saleAmount, 2) . "</td>";
								echo "<td style='text-align:right;'>" . number_format($max_discount, 2) . "</td>";
								echo "<td style='text-align:right;'>" . number_format($amount, 2) . "</td>";

								$staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
								$staffSql = $db->prepare($staffQuery);
								$staffSql->execute();
								$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
								foreach ($staffRows as $staffRows) {
									echo "<td>" . $staffRows['fullname'] . "</td>";
								}

								echo "<td>" . $membersRows['team_name'] . "</td>";
								echo "<td>" . $membersRows['staff_referral'] . "</td>";
							}
						}
					} else {

						$agentQuery = "SELECT * FROM locations WHERE id='" . $paymentRows['agent_id'] . "' LIMIT 1";
						$locationsql = $db->prepare($agentQuery);
						$locationsql->execute();
						$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
						foreach ($agentRows as $agentRows) {
							echo "<td>" . $agentRows['name'] . "</td>";
						}

						$membersQuery = "SELECT * FROM members WHERE id='" . $paymentRows['user'] . "' LIMIT 1";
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
							echo "<td>{$membersRows['fullname']} - {$membersRows['id_no']} - {$membersRows['contact_no']}</td>";

							$saleAmount = $paymentRows['amount'];
							$max_discount = $paymentRows['max_discount'];
							$amount = $saleAmount - $max_discount;

							echo "<td style='text-align:right;'>" . number_format($saleAmount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($max_discount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($amount, 2) . "</td>";

							$staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
							$staffSql = $db->prepare($staffQuery);
							$staffSql->execute();
							$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
							foreach ($staffRows as $staffRows) {
								echo "<td>" . $staffRows['fullname'] . "</td>";
							}

							echo "<td>" . $membersRows['team_name'] . "</td>";
							echo "<td>" . $membersRows['staff_referral'] . "</td>";
						}
					}
					echo "</tr>";
					break;

				case 'cash':
					echo "<tr>";
					echo "<td>" . $paymentRows['payment_date'] . "</td>";
					echo "<td>" . $paymentRows['id'] . "</td>";
					echo "<td><span class='label success'>Cash</span></td>";
					$agentQuery = "SELECT * FROM locations WHERE id='" . $paymentRows['agent_id'] . "' LIMIT 1";
					$locationsql = $db->prepare($agentQuery);
					$locationsql->execute();
					$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);

					foreach ($agentRows as $agentRows) {
						echo "<td>" . $agentRows['name'] . "</td>";
					}

					$productQuery = "SELECT * FROM products WHERE id='" . $paymentRows['product'] . "' LIMIT 1";
					$productSql = $db->prepare($productQuery);
					$productSql->execute();
					$productRow = $productSql->fetchAll(PDO::FETCH_ASSOC);

					foreach ($productRow as $productRow) {
						echo "<td>" . $productRows['name'] . "</td>";
						echo "<td>" . $productRow['registration_number'] . "</td>";
					}

					$membersQuery = "SELECT * FROM members WHERE id='" . $paymentRows['user'] . "' LIMIT 1";
					$membersSql = $db->prepare($membersQuery);
					$membersSql->execute();
					$membersRows = $membersSql->fetchAll(PDO::FETCH_ASSOC);

					foreach ($membersRows as $membersRows) {
						echo "<td>{$membersRows['fullname']} - {$membersRows['id_no']} - {$membersRows['contact_no']}</td>";

						$saleAmount = $paymentRows['amount'];
						$max_discount = $paymentRows['max_discount'];
						$amount = $saleAmount - $max_discount;

						echo "<td style='text-align:right;'>" . number_format($saleAmount, 2) . "</td>";
						echo "<td style='text-align:right;'>" . number_format($max_discount, 2) . "</td>";
						echo "<td style='text-align:right;'>" . number_format($amount, 2) . "</td>";

						$staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
						$staffSql = $db->prepare($staffQuery);
						$staffSql->execute();
						$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
						foreach ($staffRows as $staffRows) {
							echo "<td>" . $staffRows['fullname'] . "</td>";
						}

						echo "<td>" . $membersRows['team_name'] . "</td>";
						echo "<td>" . $membersRows['staff_referral'] . "</td>";
					}
					echo "</tr>";
					break;

				case 'fine':
					echo "<tr>";
					echo "<td>" . $paymentRows['payment_date'] . "</td>";
					echo "<td>" . $paymentRows['id'] . "</td>";
					echo "<td><span class='label orange'>Fine</span></td>";

					$installmentQuery = "SELECT * FROM installments WHERE id='" . $paymentRows['installment_id'] . "' LIMIT 1";
					$installmentSql = $db->prepare($installmentQuery);
					$installmentSql->execute();
					$installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
					foreach ($installmentRows as $installmentRows) {

						$agentQuery = "SELECT * FROM locations WHERE id='" . $paymentRows['agent_id'] . "' LIMIT 1";
						$locationsql = $db->prepare($agentQuery);
						$locationsql->execute();
						$agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
						foreach ($agentRows as $agentRows) {
							echo "<td>" . $agentRows['name'] . "</td>";
						}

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
							echo "<td>{$membersRows['fullname']} - {$membersRows['id_no']} - {$membersRows['contact_no']}</td>";

							$saleAmount = $paymentRows['amount'];
							$max_discount = $paymentRows['max_discount'];
							$amount = $saleAmount - $max_discount;

							echo "<td style='text-align:right;'>" . number_format($saleAmount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($max_discount, 2) . "</td>";
							echo "<td style='text-align:right;'>" . number_format($amount, 2) . "</td>";

							$staffQuery = "SELECT * FROM sales_staff WHERE id='" . $paymentRows['taken_by'] . "'";
							$staffSql = $db->prepare($staffQuery);
							$staffSql->execute();
							$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
							foreach ($staffRows as $staffRows) {
								echo "<td>" . $staffRows['fullname'] . "</td>";
							}

							echo "<td>" . $membersRows['team_name'] . "</td>";
							echo "<td>" . $membersRows['staff_referral'] . "</td>";
						}
					}
					echo "</tr>";
					break;
			}
		}
		echo "</table>";

		$sumquery = "SELECT SUM(amount) as total, SUM(max_discount) as max_discount FROM payments WHERE payment_date BETWEEN :from_date AND :to_date ORDER by type ASC";
		$sumsql = $db->prepare($sumquery);
		$sumsql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));

		$sumrows = $sumsql->fetchAll(PDO::FETCH_ASSOC);
		foreach ($sumrows as $sumrows) {
			$grandtotal = $sumrows['total'] - $sumrows['max_discount'];
			echo "<table>
				<tr>
				<td>SALE TOTAL</td>
				<td>:</td>
				<td style='text-align: right;'>" . number_format($sumrows['total'], 2) . "</td>
				</tr>
				<tr>
				<td>max_discount TOTAL</td>
				<td>:</td>
				<td style='text-align: right;'>" . number_format($sumrows['max_discount'], 2) . "</td>
				</tr>
				<tr>
				<td>GRAND TOTAL</td>
				<td>:</td>
				<td style='text-align: right;'>" . number_format($grandtotal, 2) . "</td>
				</tr>
				</table>";
		}
		echo "</div>";
	}
	?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
	var table;
	$(document).ready(function() {
		table = $('#example').DataTable({
			lengthChange: false,
			responsive: true,
			searching: false,
			scrollX: false,
		});

		$('.date').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
	});

	function fnExcelReport(type) {
		var data = document.getElementById('datatable');
		var file = XLSX.utils.table_to_book(data, {
			sheet: "sheet1"
		});
		XLSX.write(file, {
			bookType: type,
			bookSST: true,
			type: 'base64'
		});
		var fileName = "Total_Sales_Report_" + $("#from_date").val() + "_" + $("#to_date").val() + '.';
		XLSX.writeFile(file, fileName + type);
	}
	document.getElementById('export_button').addEventListener('click', () => {
		fnExcelReport('xlsx');
	});
</script>