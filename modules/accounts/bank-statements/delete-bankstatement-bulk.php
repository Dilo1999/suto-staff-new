<?php
if (!defined('direct')) {
  die('Sorry');
}
?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="row">
	<h3>BULK DELETE BANK STATEMENTS (UNVERIFIED ONLY):</h3>
	<?php
	if (isset($_POST['bulk_delete'])) {
		try {
			$from_date = $_POST['from_date'];
			$to_date = $_POST['to_date'];

			// First, count how many will be deleted
			$countQuery = "SELECT COUNT(*) as total FROM bank_statements
			WHERE is_verified = 'no' AND DATE(posted_date) BETWEEN DATE(:from_date) AND DATE(:to_date)";
			$countSql = $db->prepare($countQuery);
			$countSql->execute([':from_date' => $from_date, ':to_date' => $to_date]);
			$countResult = $countSql->fetch(PDO::FETCH_ASSOC);
			$totalCount = $countResult['total'];

			if ($totalCount > 0) {
				// Delete unverified bank statements
				$deleteQuery = "DELETE FROM bank_statements
				WHERE is_verified = 'no' AND DATE(posted_date) BETWEEN DATE(:from_date) AND DATE(:to_date)";
				$deleteSql = $db->prepare($deleteQuery);
				$deleteSql->execute([':from_date' => $from_date, ':to_date' => $to_date]);

				echo "<script>
					Swal.fire({
						icon: 'success',
						title: 'Deleted Successfully',
						html: '<strong>{$totalCount}</strong> unverified bank statement(s) deleted from <strong>{$from_date}</strong> to <strong>{$to_date}</strong>',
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
						title: 'No Records Found',
						text: 'No unverified bank statements found in the selected date range.',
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
	?>

	<form method="post" onsubmit="return confirmDelete();">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 panel columns">
			<div class="large-6 columns">
				<label for="">Delete From (Posted Date):</label>
				<input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d'); ?>" required>
			</div>
			<div class="large-6 columns">
				<label for="">Delete To (Posted Date):</label>
				<input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('Y-m-d'); ?>" required>
			</div>
			<hr>

			<div class="alert-box warning radius">
				<strong>Warning:</strong> This will delete ALL UNVERIFIED bank statements between the selected dates. Verified statements will NOT be deleted.
			</div>
			<div class="alert-box alert radius">
				I <?php echo $_SESSION['staffname']; ?>, confirm that I want to delete all unverified bank statements in the selected date range.
			</div>

			<button type="submit" name="bulk_delete" class="button alert radius">Delete Unverified Statements</button>
			<button type="button" onclick="history.go(-1);" class="button secondary radius">Cancel</button>
		</div>
	</form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>

<script type="text/javascript">
	$(document).ready(function() {
		$('*[name=from_date], *[name=to_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
	});

	function confirmDelete() {
		var fromDate = $('#from_date').val();
		var toDate = $('#to_date').val();

		if (!fromDate || !toDate) {
			Swal.fire({
				icon: 'error',
				title: 'Missing Dates',
				text: 'Please select both from and to dates.',
			});
			return false;
		}

		return confirm('Are you sure you want to delete all UNVERIFIED bank statements from ' + fromDate + ' to ' + toDate + '?\n\nThis action cannot be undone!');
	}
</script>
