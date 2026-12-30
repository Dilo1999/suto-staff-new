<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="large-12 columns">
	<h4>ROADWORTHINESS</h4>
	
	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">Sticker Status:</label>
			<select name="sticker_status" id="sticker_status">
				<option value="active" selected>Active</option>
				<option value="expired">Expired</option>
				<option value="deactivated">Deactivated</option>
			</select>
		</div>
		<button type="submit" name="btnFilterForm" class="button success tiny" style="margin-top: 16px;">View</button>
		<hr>
	</form>
	
	<?php
	if (isset($_POST['btnFilterForm'])) {
		$sticker_status = ($_POST['sticker_status']);
	?>
	<table id="example" class="display nowrap" style="width:100%;">
		<thead>
			<tr>
				<td>Date:</td>
				<th>Booked:</th>
				<th>Model/Product:</th>
				<th>Customer:</th>
				<td>Reg #:</td>
				<td>From:</td>
				<td>To:</td>
				<td>Countdown:</td>
				<td>Amount:</td>
				<td>Type:</td>
				<td>Status:</td>
				<td style='text-align:right;'><a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-roadworthiness">Add New</a></td>
			</tr>
		</thead>
		<tbody>
			<?php
			$rwQuery = "SELECT rwt.*, 
			modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
			mem.booked_date, mem.type, mem.sale_type, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, 
			pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number,
            mem.financer_id, fin.financer_name
			FROM roadworthiness as rwt
			LEFT JOIN member_products as mempro on rwt.product_id = mempro.product_id
			LEFT JOIN members as mem on mempro.member_id = mem.id			
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN models as modl on mem.model_id = modl.model_id
            LEFT JOIN financer as fin on mem.financer_id = fin.financer_id
			WHERE rwt.sticker_status=:sticker_status
			ORDER BY rwt.created_date DESC";

			$rwSql = $db->prepare($rwQuery);
		    $rwSql->execute([':sticker_status' => $sticker_status]);
			$rwRows = $rwSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($rwRows as $rwRows) {
				echo "<tr>";
				echo "<td>                        
                <p style='margin-bottom:0px;'>" . date('Y-M-d', strtotime($rwRows['created_date'])) . "</p>
                <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$rwRows['created_by']}</p>
                </td>";

				echo "<td>                        
                <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($rwRows['booked_date'])) . "</p>
                <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$rwRows['type']} - {$rwRows['sale_type']}</p>
                </td>";

				if (empty($rwRows['member_product_id'])) {
					echo "<td style='color: red;'>{$rwRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
				} else {
					echo "<td style='color: blue;'>{$rwRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$rwRows['engine_no']} - {$rwRows['frame_no']}</p></td>";
				}

				if (empty($rwRows['financer_id'])) {
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $rwRows['member_id'] . "'>{$rwRows['fullname']}
                	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$rwRows['id_no']} - {$rwRows['contact_no']}</p></td>";
				} else {
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $rwRows['member_id'] . "'>{$rwRows['fullname']} ({$rwRows['financer_name']})
                	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$rwRows['id_no']} - {$rwRows['contact_no']}</p></td>";
				}
				echo "<td><span class='radius primary label'>" . $rwRows['registration_number'] . "</span></td>";

				echo "<td style='color:blue;'>" . $rwRows['from_date'] . "</td>";
				echo "<td style='color:blue;'>" . $rwRows['to_date'] . "</td>";

				$toDate = new DateTime($rwRows['to_date']);
				$nowDate = new DateTime();
				$difDays = (array) date_diff($toDate, $nowDate);
				echo "<td>" . $difDays['days'] . "</td>";


				echo "<td>" . $rwRows['fee_amount'] . "</td>";
				if ($rwRows['sticker_type'] == 'new') {
					echo "<td><span class='radius success label'>New</span></td>";
				} else {
					echo "<td><span class='radius alert label'>Renewal</span></td>";
				}

				if ($rwRows['sticker_status'] == 'active') {
					echo "<td><span class='radius success label'>Active</span></td>";
				} else if ($rwRows['sticker_status'] == 'expired') {
					echo "<td><span class='radius alert label'>Expired</span></td>";
				} else {
					echo "<td><span class='radius black label'>Deactivated</span></td>";
				}

				echo "<td style='text-align:right;'>";
				if (preg_match("/root/", $_SESSION['user_level']) or preg_match("/admin/", $_SESSION['user_level'])) {
					echo "<a style='color:orange;' href='" . $siteurl . "edit-roadworthiness/" . $rwRows['roadworthiness_id'] . "'><u>Edit</u></a>
		        	<a style='color:red;' href='" . $siteurl . "delete-roadworthiness/" . $rwRows['roadworthiness_id'] . "'><u>Delete</u></a>";
				} else {
					echo "<a style='color:orange;' href='" . $siteurl . "edit-roadworthiness/" . $rwRows['roadworthiness_id'] . "'><u>Edit</u></a>";
				}
				echo "</td>";
				echo "</tr>";
			}
			?>
		</tbody>
	</table>
	<?php
	}
	?>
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
	
	if (window.history.replaceState) {
		window.history.replaceState(null, null, window.location.href);
	}
	
	$(document).ready(function() {
		$('#example').DataTable({
			lengthChange: true,
			responsive: true,
			searching: true,
			scrollX: false,
			ordering: false,
			lengthMenu: [
				[50, 100, 250, -1],
				[50, 100, 250, 'All'],
			]
		});
	});

	$("a.payments").colorbox({
		onComplete: function() {

		}
	});
</script>