<?php
if (!defined('direct')) {
  die('Sorry');
}
?>

<div class="row">
	<h3>DIAGNOSTIC: Check Date Formats</h3>

	<?php
	try {
		// Sample bank statement
		$bankQuery = "SELECT bankstatement_Id, posted_date, effective_date, transaction_description_1, reference_number, credit_amount, created_Date
		FROM bank_statements
		WHERE is_verified = 'no'
		ORDER BY created_Date DESC
		LIMIT 5";
		$bankSql = $db->prepare($bankQuery);
		$bankSql->execute();
		$bankRows = $bankSql->fetchAll(PDO::FETCH_ASSOC);

		echo "<div class='large-12 panel columns'>";
		echo "<h4>Sample Bank Statements (Last 5 Uploaded):</h4>";
		echo "<table style='width: 100%; border: 1px solid #ddd;'>";
		echo "<thead>";
		echo "<tr style='background: #f5f5f5;'>";
		echo "<th>ID</th>";
		echo "<th>Posted Date</th>";
		echo "<th>Effective Date</th>";
		echo "<th>Transaction Desc 1</th>";
		echo "<th>Reference #</th>";
		echo "<th>Amount</th>";
		echo "</tr>";
		echo "</thead>";
		echo "<tbody>";

		foreach ($bankRows as $row) {
			echo "<tr>";
			echo "<td>{$row['bankstatement_Id']}</td>";
			echo "<td><strong>{$row['posted_date']}</strong></td>";
			echo "<td>{$row['effective_date']}</td>";
			echo "<td>{$row['transaction_description_1']}</td>";
			echo "<td>{$row['reference_number']}</td>";
			echo "<td>" . number_format($row['credit_amount'], 2) . "</td>";
			echo "</tr>";
		}

		echo "</tbody>";
		echo "</table>";
		echo "</div>";

		// Now check matching payment records
		foreach ($bankRows as $bankRow) {
			$payQuery = "SELECT id, referenceNumber, referenceDate, amount, user
			FROM payment_master
			WHERE referenceNumber = :ref
			LIMIT 3";
			$paySql = $db->prepare($payQuery);
			$paySql->execute([':ref' => $bankRow['reference_number']]);
			$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);

			echo "<div class='large-12 panel columns' style='background: #f9f9f9; margin-top: 10px;'>";
			echo "<h5>🔍 Matching Payment Records for Reference: <strong>{$bankRow['reference_number']}</strong></h5>";
			echo "<p><strong>Bank Statement Posted Date:</strong> <span style='color: blue;'>{$bankRow['posted_date']}</span></p>";

			if (count($payRows) > 0) {
				echo "<table style='width: 100%; border: 1px solid #ddd;'>";
				echo "<thead>";
				echo "<tr style='background: #e7f4ff;'>";
				echo "<th>Payment ID</th>";
				echo "<th>Reference Date</th>";
				echo "<th>Amount</th>";
				echo "<th>Customer ID</th>";
				echo "<th>Date Match?</th>";
				echo "</tr>";
				echo "</thead>";
				echo "<tbody>";

				foreach ($payRows as $payRow) {
					$dateMatch = (date('Y-m-d', strtotime($bankRow['posted_date'])) == date('Y-m-d', strtotime($payRow['referenceDate']))) ?
						'<span style="color: green;">✅ YES</span>' :
						'<span style="color: red;">❌ NO (Payment: ' . $payRow['referenceDate'] . ')</span>';

					$amountMatch = ($bankRow['credit_amount'] == $payRow['amount']) ?
						'<span style="color: green;">✅</span>' :
						'<span style="color: red;">❌</span>';

					echo "<tr>";
					echo "<td>R-{$payRow['id']}</td>";
					echo "<td><strong style='color: red;'>{$payRow['referenceDate']}</strong></td>";
					echo "<td>{$amountMatch} " . number_format($payRow['amount'], 2) . "</td>";
					echo "<td>CUS-" . sprintf('%06d', $payRow['user']) . "</td>";
					echo "<td>{$dateMatch}</td>";
					echo "</tr>";
				}

				echo "</tbody>";
				echo "</table>";
			} else {
				echo "<p style='color: orange;'>⚠️ No payment records found with this reference number!</p>";
			}

			echo "</div>";
		}

		// Check for date offset pattern
		echo "<div class='large-12 panel columns' style='background: #fff3cd; margin-top: 20px;'>";
		echo "<h4>🔧 Possible Issues:</h4>";
		echo "<ol>";
		echo "<li><strong>Excel Date Conversion:</strong> Excel dates might be off by 1 day when converted</li>";
		echo "<li><strong>Date Format:</strong> The date format in Excel might be DD-MM-YYYY instead of YYYY-MM-DD</li>";
		echo "<li><strong>Timezone Issue:</strong> Server timezone might be affecting date conversion</li>";
		echo "</ol>";
		echo "<p><strong>Recommendation:</strong> Check the actual dates in your Excel file vs what's stored in the database.</p>";
		echo "</div>";

	} catch (PDOException $e) {
		echo "<div class='alert-box alert'>" . $e->getMessage() . "</div>";
	}
	?>

	<div class="large-12 columns">
		<a href="<?php echo $siteurl; ?>view-bankstatement" class="button radius">Back to Bank Statements</a>
	</div>
</div>

<style>
table {
	border-collapse: collapse;
}
table th, table td {
	padding: 10px;
	border: 1px solid #ddd;
	text-align: left;
}
table th {
	font-weight: bold;
}
</style>
