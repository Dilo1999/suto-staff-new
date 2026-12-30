<?php
if (!defined('direct')) {
	die('sorry');
}
$dataPoints = array();
?>
<div class="large-12 columns">
	<h1 class="large-12 columns">FINANCE DASHBOARD</h1>

	<hr>
	<!--START STAFF-->
	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>INDIVIDUAL USER PERFORMANCE FOR PAST MONTH:</legend>
			<hr>
			<table id="staff_table" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>Staff Name:</th>
						<th>Full Cash:</th>
						<th>Installment:</th>
						<th>Corporate:</th>
						<th>Total:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$sql = "SELECT staff.fullname,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.staff_referral = staff.fullname AND mem.type = 'cash' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as FullCashSale,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.staff_referral = staff.fullname AND mem.type = 'installment' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as InstallmentSale,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.staff_referral = staff.fullname AND mem.type = 'corporate' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as CorporateSale,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.staff_referral = staff.fullname AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as TotalSale					
					FROM sales_staff as staff
					WHERE staff.status = 1";
					$q = $db->prepare($sql);
					$q->execute();
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						if ($rows['TotalSale'] > 0) {
							echo "<tr>";
							echo "<td>" . $rows['fullname'] . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['FullCashSale'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['InstallmentSale'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['CorporateSale'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['TotalSale'], 0) . "</td>";
							echo "</tr>";
						}
					}
					?>
				</tbody>
			</table>
			<br>
			<?php
			$sql = "SELECT SUM((SELECT COUNT(mem.id) FROM members as mem
			WHERE mem.staff_referral = staff.fullname AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW()))) as TotalSale					
			FROM sales_staff as staff
			WHERE staff.status = 1";
			$q = $db->prepare($sql);
			$q->execute();
			$rows = $q->fetchAll(PDO::FETCH_ASSOC);
			foreach ($rows as $rows) {
				echo "<table style='width:100%;'>						
				<tr style='background-color: darkgray;'>						
				<td>TOTAL CYCLES</td>						
				<td>:</td>						
				<td style='text-align: right;'>" . number_format($rows['TotalSale'], 2) . "</td>						
				</tr>								
				</table>";
			}
			?>
		</fieldset>
	</div>
	<!--END STAFF-->

	<!--START TEAM-->
	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>INDIVIDUAL TEAM PERFORMANCE FOR PAST MONTH:</legend>
			<hr>
			<table id="team_table" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>Team Name:</th>
						<th>Full Cash:</th>
						<th>Installment:</th>
						<th>Corporate:</th>
						<th>Total:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$sql = "SELECT loc.name,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.team_name = loc.name AND mem.type = 'cash' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as FullCashSale,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.team_name = loc.name AND mem.type = 'installment' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as InstallmentSale,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.team_name = loc.name AND mem.type = 'corporate' AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as CorporateSale,
					(SELECT COUNT(mem.id) FROM members as mem
					WHERE mem.team_name = loc.name AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())) as TotalSale					
					FROM locations as loc
					WHERE loc.status = 1";
					$q = $db->prepare($sql);
					$q->execute();
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						if ($rows['TotalSale'] > 0) {
							echo "<tr>";
							echo "<td>" . $rows['name'] . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['FullCashSale'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['InstallmentSale'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['CorporateSale'], 0) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($rows['TotalSale'], 0) . "</td>";
							echo "</tr>";
						}
					}
					?>
				</tbody>
			</table>
		</fieldset>
	</div>
	<!--END TEAM-->

	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
	<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
	<script type="text/javascript" src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>

	<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
	<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
	<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
	<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

	<script type="text/javascript">
		$(document).ready(function() {
			$('#staff_table').DataTable({
				responsive: true,
				lengthChange: false,
				info: false,
				searching: false,
				scrollX: false,
				order: [
					[4, 'DESC']
				],
			});
			$('#team_table').DataTable({
				responsive: true,
				lengthChange: false,
				info: false,
				searching: false,
				scrollX: false,
				order: [
					[4, 'DESC']
				],
			});
		});
	</script>
</div>