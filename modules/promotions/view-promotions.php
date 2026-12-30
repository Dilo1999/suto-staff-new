<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h4>PROMOTIONS</h4>

	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<td>Created:</td>
				<td>Created By:</td>
				<td>Promo:</td>
				<td>Code:</td>
				<td>Type:</td>
				<td>Start Date:</td>
				<td>End Date:</td>
				<td>Advance:</td>
				<td>Discount:</td>
				<td>Cycles:</td>
				<td>Status:</td>
				<td style="text-align: right;">
					<a class="radius success label" style="color:white" href="add-promotion">Add New</a>
				</td>
			</tr>
		</thead>
		<tbody>
			<?php
			$promoQuery = "SELECT * FROM promotions ORDER BY created_date DESC";
			$promoSql = $db->prepare($promoQuery);
			$promoSql->execute();
			$promoRows = $promoSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($promoRows as $promoRows) {
				echo "<tr>";
				echo "<td>" . $promoRows['created_date'] . "</td>";
				echo "<td>" . $promoRows['created_by'] . "</td>";
				echo "<td>" . $promoRows['name'] . "</td>";
				echo "<td>" . $promoRows['promo_code'] . "</td>";
				echo "<td>" . $promoRows['type'] . "</td>";
				echo "<td>" . $promoRows['start_date'] . "</td>";
				echo "<td>" . $promoRows['end_date'] . "</td>";
				echo "<td>" . $promoRows['advance'] . "</td>";
				echo "<td>" . $promoRows['discount'] . "</td>";

				echo "<td></td>";
				echo "<td>" . $promoRows['status'] . "</td>";
				echo "<td style='text-align: right;'>
		    		<a class='radius oragne label' href='" . $siteurl . "edit-promotion/" . $promoRows['promotion_id'] . "'>Edit</a>
					<a class='radius blue label' href='" . $siteurl . "detail-promotion/" . $promoRows['promotion_id'] . "'>Detail</a>
		    		<a class='radius alert label' href='" . $siteurl . "delete-promotion/" . $promoRows['promotion_id'] . "'>Delete</a>
		    	</td>";
				echo "</tr>";
			}
			?>
		</tbody>
	</table>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
	var table;
	$(document).ready(function() {
		table = $('#example').DataTable({
			lengthChange: true,
			responsive: true,
			searching: true,
			scrollX: false,
			lengthMenu: [
				[50, 100, 250, -1],
				[50, 100, 250, 'All'],
			],
			order: [
				[0, 'desc']
			],
		});
	});

	$("a.payments").colorbox({
		onComplete: function() {

		}
	});
</script>