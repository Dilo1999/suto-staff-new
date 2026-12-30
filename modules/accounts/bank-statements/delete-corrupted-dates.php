<?php
if (!defined('direct')) {
  die('Sorry');
}
?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="row">
	<h3>DELETE CORRUPTED BANK STATEMENTS (0000-00-00 Dates):</h3>
	<?php
	if (isset($_POST['delete_corrupted'])) {
		try {
			// First, count how many will be deleted
			$countQuery = "SELECT COUNT(*) as total FROM bank_statements
			WHERE posted_date = '0000-00-00' OR posted_date IS NULL
			OR effective_date = '0000-00-00' OR effective_date IS NULL";
			$countSql = $db->prepare($countQuery);
			$countSql->execute();
			$countResult = $countSql->fetch(PDO::FETCH_ASSOC);
			$totalCount = $countResult['total'];

			if ($totalCount > 0) {
				// Delete corrupted bank statements
				$deleteQuery = "DELETE FROM bank_statements
				WHERE posted_date = '0000-00-00' OR posted_date IS NULL
				OR effective_date = '0000-00-00' OR effective_date IS NULL";
				$deleteSql = $db->prepare($deleteQuery);
				$deleteSql->execute();

				echo "<script>
					Swal.fire({
						icon: 'success',
						title: 'Deleted Successfully',
						html: '<strong>{$totalCount}</strong> corrupted bank statement(s) with invalid dates (0000-00-00) have been deleted.',
						confirmButtonText: 'OK'
					}).then((result) => {
						if (result.isConfirmed) {
							window.location.href = '" . $siteurl . "view-bankstatement';
						}
					});
				</script>";
			} else {
				echo "<script>
					Swal.fire({
						icon: 'info',
						title: 'No Corrupted Records Found',
						text: 'All bank statements have valid dates.',
						confirmButtonText: 'OK'
					});
				</script>";
			}
		} catch (PDOException $e) {
			echo "<script>
				Swal.fire({
					icon: 'error',
					title: 'Error',
					text: '" . addslashes($e->getMessage()) . "',
					confirmButtonText: 'OK'
				});
			</script>";
		}
	}

	// Show preview of corrupted records
	try {
		$previewQuery = "SELECT COUNT(*) as total FROM bank_statements
		WHERE posted_date = '0000-00-00' OR posted_date IS NULL
		OR effective_date = '0000-00-00' OR effective_date IS NULL";
		$previewSql = $db->prepare($previewQuery);
		$previewSql->execute();
		$previewResult = $previewSql->fetch(PDO::FETCH_ASSOC);
		$corruptedCount = $previewResult['total'];

		echo "<div class='large-12 panel columns' style='background: #fff3cd;'>";
		echo "<h4>⚠️ Corrupted Records Found: <strong>{$corruptedCount}</strong></h4>";
		echo "<p>These records have invalid dates (0000-00-00) and cannot be verified.</p>";
		echo "</div>";

		if ($corruptedCount > 0) {
			// Show sample of corrupted records
			$sampleQuery = "SELECT * FROM bank_statements
			WHERE posted_date = '0000-00-00' OR posted_date IS NULL
			OR effective_date = '0000-00-00' OR effective_date IS NULL
			LIMIT 10";
			$sampleSql = $db->prepare($sampleQuery);
			$sampleSql->execute();
			$sampleRows = $sampleSql->fetchAll(PDO::FETCH_ASSOC);

			echo "<div class='large-12 columns'>";
			echo "<h5>Sample Corrupted Records (First 10):</h5>";
			echo "<table style='width: 100%; border: 1px solid #ddd;'>";
			echo "<thead>";
			echo "<tr style='background: #f5f5f5;'>";
			echo "<th>ID</th>";
			echo "<th>Posted Date</th>";
			echo "<th>Effective Date</th>";
			echo "<th>Reference #</th>";
			echo "<th>Amount</th>";
			echo "<th>Created Date</th>";
			echo "</tr>";
			echo "</thead>";
			echo "<tbody>";

			foreach ($sampleRows as $row) {
				echo "<tr>";
				echo "<td>{$row['bankstatement_Id']}</td>";
				echo "<td style='color: red;'>{$row['posted_date']}</td>";
				echo "<td style='color: red;'>{$row['effective_date']}</td>";
				echo "<td>{$row['reference_number']}</td>";
				echo "<td>" . number_format($row['credit_amount'], 2) . "</td>";
				echo "<td>{$row['created_Date']}</td>";
				echo "</tr>";
			}

			echo "</tbody>";
			echo "</table>";
			echo "</div>";
		}
	} catch (PDOException $e) {
		echo "<div class='alert-box alert'>" . $e->getMessage() . "</div>";
	}
	?>

	<form method="post" onsubmit="return confirmDelete();">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 panel columns">
			<div class="alert-box alert radius">
				<strong>Warning:</strong> This will delete ALL bank statements with invalid dates (0000-00-00).
				This is necessary because the old upload had a bug that corrupted the dates.
			</div>
			<div class="alert-box info radius">
				After deletion, you can re-upload your Excel file with the fixed date parser.
			</div>
			<div class="alert-box alert radius">
				I <?php echo $_SESSION['staffname']; ?>, confirm that I want to delete all corrupted bank statements.
			</div>

			<?php if ($corruptedCount > 0) { ?>
				<button type="submit" name="delete_corrupted" class="button alert radius">Delete <?php echo $corruptedCount; ?> Corrupted Record(s)</button>
			<?php } else { ?>
				<p style="color: green; font-weight: bold;">✅ No corrupted records found! All dates are valid.</p>
			<?php } ?>

			<button type="button" onclick="history.go(-1);" class="button secondary radius">Cancel</button>
		</div>
	</form>
</div>

<script type="text/javascript">
	function confirmDelete() {
		return confirm('Are you sure you want to delete all corrupted bank statements?\n\nThis action cannot be undone!');
	}
</script>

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
