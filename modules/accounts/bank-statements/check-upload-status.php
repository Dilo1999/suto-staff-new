<?php
if (!defined('direct')) {
  die('Sorry');
}
?>

<div class="row">
	<h3>DIAGNOSTIC: Check Bank Statement Upload Status</h3>

	<?php
	try {
		// Check total bank statements
		$totalQuery = "SELECT COUNT(*) as total FROM bank_statements";
		$totalSql = $db->prepare($totalQuery);
		$totalSql->execute();
		$totalResult = $totalSql->fetch(PDO::FETCH_ASSOC);

		// Check unverified statements
		$unverifiedQuery = "SELECT COUNT(*) as total FROM bank_statements WHERE is_verified = 'no'";
		$unverifiedSql = $db->prepare($unverifiedQuery);
		$unverifiedSql->execute();
		$unverifiedResult = $unverifiedSql->fetch(PDO::FETCH_ASSOC);

		// Check verified statements
		$verifiedQuery = "SELECT COUNT(*) as total FROM bank_statements WHERE is_verified = 'yes'";
		$verifiedSql = $db->prepare($verifiedQuery);
		$verifiedSql->execute();
		$verifiedResult = $verifiedSql->fetch(PDO::FETCH_ASSOC);

		// Get recent uploads (last 10)
		$recentQuery = "SELECT * FROM bank_statements ORDER BY created_Date DESC LIMIT 10";
		$recentSql = $db->prepare($recentQuery);
		$recentSql->execute();
		$recentRows = $recentSql->fetchAll(PDO::FETCH_ASSOC);

		// Check payment_master count
		$paymentQuery = "SELECT COUNT(*) as total FROM payment_master";
		$paymentSql = $db->prepare($paymentQuery);
		$paymentSql->execute();
		$paymentResult = $paymentSql->fetch(PDO::FETCH_ASSOC);

		echo "<div class='large-12 panel columns'>";
		echo "<h4>Database Statistics:</h4>";
		echo "<p><strong>Total Bank Statements:</strong> " . $totalResult['total'] . "</p>";
		echo "<p><strong>Unverified Bank Statements:</strong> <span style='color: orange;'>" . $unverifiedResult['total'] . "</span></p>";
		echo "<p><strong>Verified Bank Statements:</strong> <span style='color: green;'>" . $verifiedResult['total'] . "</span></p>";
		echo "<p><strong>Total Payment Records:</strong> " . $paymentResult['total'] . "</p>";
		echo "</div>";

		if (count($recentRows) > 0) {
			echo "<div class='large-12 columns'>";
			echo "<h4>Recent Bank Statement Uploads (Last 10):</h4>";
			echo "<table style='width: 100%; border: 1px solid #ddd;'>";
			echo "<thead>";
			echo "<tr style='background: #f5f5f5;'>";
			echo "<th>ID</th>";
			echo "<th>Posted Date</th>";
			echo "<th>Reference #</th>";
			echo "<th>Amount</th>";
			echo "<th>Is Verified</th>";
			echo "<th>Created Date</th>";
			echo "<th>Created By</th>";
			echo "</tr>";
			echo "</thead>";
			echo "<tbody>";

			foreach ($recentRows as $row) {
				$verifiedColor = $row['is_verified'] == 'yes' ? 'green' : 'orange';
				echo "<tr>";
				echo "<td>{$row['bankstatement_Id']}</td>";
				echo "<td>{$row['posted_date']}</td>";
				echo "<td>{$row['reference_number']}</td>";
				echo "<td>" . number_format($row['credit_amount'], 2) . "</td>";
				echo "<td style='color: {$verifiedColor}; font-weight: bold;'>{$row['is_verified']}</td>";
				echo "<td>{$row['created_Date']}</td>";
				echo "<td>{$row['created_by']}</td>";
				echo "</tr>";
			}

			echo "</tbody>";
			echo "</table>";
			echo "</div>";
		} else {
			echo "<div class='alert-box warning'>No bank statements found in database. Please upload via 'Add Bulk' first.</div>";
		}

		// Show instructions
		echo "<div class='large-12 panel columns' style='margin-top: 20px; background: #e7f4ff;'>";
		echo "<h4>📋 How to Upload and Verify Bank Statements:</h4>";
		echo "<ol>";
		echo "<li><strong>Step 1:</strong> Click <a href='" . $siteurl . "add-bankstatement-bulk'>Add Bulk</a> button</li>";
		echo "<li><strong>Step 2:</strong> Select your Excel file and click Import</li>";
		echo "<li><strong>Step 3:</strong> Wait for upload confirmation (check counts above)</li>";
		echo "<li><strong>Step 4:</strong> Click <a href='" . $siteurl . "autoverify-bankstatement'>Auto Verify</a> button</li>";
		echo "<li><strong>Step 5:</strong> Select date range and click Verify</li>";
		echo "</ol>";
		echo "<p><strong>Note:</strong> Auto Verify does NOT read the Excel file. It reads from the database table after you upload.</p>";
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
