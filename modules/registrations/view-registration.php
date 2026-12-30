<?php
if (!defined('direct')) {
	die('Sorry');
}
?>

<div class="large-12 columns">
	<h4>REGISTRATIONS</h4>
	
	<form action="" method="post">
		<div class="large-2 columns">
			<label for="">Registration Status:</label>
			<select name="$reg_status" id="$reg_status">
				<option value="no" selected>Penidng</option>
				<option value="yes">Collected</option>
			</select>
		</div>
		<button type="submit" name="btnFilterForm" class="button success tiny" style="margin-top: 16px;">View</button>
		<hr>
	</form>
	
	<?php
	if (isset($_POST['btnFilterForm'])) {
		$reg_status = ($_POST['$reg_status']);

	?>
		<table id="example" class="display nowrap" style="width:100%;">
			<thead>
			    <tr>
			        <td>Date:</td>
				    <th>Booked:</th>
				    <th>Model/Product:</th>
				    <th>Customer:</th>
				    <td>Reg #:</td>
				    <td>Ref #:</td>
				    <td>Sumbitted On:</td>
				    <td>Paid On:</td>
				    <td>Collected On:</td>
				    <td>Amount:</td>
				    <td>Status:</td>
				    <td><a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-registration">Add New</a></td>
			    </tr>
			</thead>
			<tbody>
				<?php
				$regRows = [];
				
				if($reg_status == "yes")
				{
				    $regQuery = "SELECT reg.*,	
				    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
				    mem.booked_date, mem.type, mem.sale_type, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.financer_id,
				    loc.name as locationName, 
				    staff.fullname as staffname, 
				    cop.financer_name, 
				    pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
				    FROM registrations as reg			
				    LEFT JOIN member_products as mempro on reg.product_id = mempro.product_id
				    LEFT JOIN members as mem on mempro.member_id = mem.id	
				    LEFT JOIN products as pro on mempro.product_id = pro.id
				    LEFT JOIN models as modl on mem.model_id = modl.model_id
				    LEFT JOIN locations as loc on mem.agent_id = loc.id
				    LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
				    LEFT JOIN financer as cop on mem.financer_id = cop.financer_id	
				    WHERE reg.status = 'collected'
				    ORDER BY reg.created_date DESC";
				    
				    $regSql = $db->prepare($regQuery);
				    $regSql->execute();
				    $regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);
				}
				else
				{
				    $regQuery = "SELECT reg.*,	
				    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
				    mem.booked_date, mem.type, mem.sale_type, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.financer_id,
				    loc.name as locationName, 
				    staff.fullname as staffname, 
				    cop.financer_name, 
				    pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
				    FROM registrations as reg			
				    LEFT JOIN member_products as mempro on reg.product_id = mempro.product_id
				    LEFT JOIN members as mem on mempro.member_id = mem.id	
				    LEFT JOIN products as pro on mempro.product_id = pro.id
				    LEFT JOIN models as modl on mem.model_id = modl.model_id
				    LEFT JOIN locations as loc on mem.agent_id = loc.id
				    LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
				    LEFT JOIN financer as cop on mem.financer_id = cop.financer_id	
				    WHERE reg.status != 'collected'
				    ORDER BY reg.created_date DESC";
				    
				    $regSql = $db->prepare($regQuery);
				    $regSql->execute();
				    $regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);
				}
				
				foreach ($regRows as $regRows) {
				    
				    echo "<tr>";
				    echo "<td>       
				    <p style='margin-bottom:0px;'>" . date('Y-M-d', strtotime($regRows['created_date'])) . "</p>
				    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$regRows['created_by']}</p>
				    </td>";

			    	echo "<td>                        
                    <p style='margin-bottom:0px;'>" . date('Y-M-d H:i:s', strtotime($regRows['booked_date'])) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$regRows['type']} - {$regRows['sale_type']}</p>
                    </td>";

				    if (empty($regRows['member_product_id'])) {
					    echo "<td style='color: red;'>{$regRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
				    } else {
					    echo "<td style='color: blue;'>{$regRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$regRows['engine_no']} - {$regRows['frame_no']}</p></td>";
				    }

				    if (empty($regRows['financer_id'])) {
					    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $regRows['member_id'] . "'>{$regRows['fullname']}
                	    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$regRows['id_no']} - {$regRows['contact_no']}</p></td>";
				    } else {
				    	echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $regRows['member_id'] . "'>{$regRows['fullname']} ({$regRows['financer_name']})
                	    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$regRows['id_no']} - {$regRows['contact_no']}</p></td>";
				    }

				    echo "<td>" . $regRows['registration_number'] . "</td>";
				    echo "<td>" . $regRows['reference'] . "</td>";
				    echo "<td style='color:blue;'>" . $regRows['submitted_date'] . "</td>";
				    echo "<td style='color:blue;'>" . $regRows['paid_date'] . "</td>";
				    echo "<td style='color:blue;'>" . $regRows['collected_date'] . "</td>";
				    
				    echo "<td style='text-align:right;'>" . number_format($regRows['amount'], 2) . "</td>";
				    
				    if ($regRows['status'] == 'dispatched') {
				        echo "<td><span class='radius alert label'>Dispatched</span></td>";
				    } else if ($regRows['status'] == 'collected') {
				        echo "<td><span class='radius success label'>Collected</span></td>";
				    } else if ($regRows['status'] == 'paid') {
				        echo "<td><span class='radius success label'>Paid</span></td>";
				    } else if ($regRows['status'] == 'submitted') {
				        echo "<td><span class='radius black label'>Submitted</span></td>";
				    } else {
				        echo "<td><span class='radius black label'>Drafted</span></td>";
				    }
				    
				    if (preg_match("/root/", $_SESSION['user_level']) or preg_match("/admin/", $_SESSION['user_level'])) {
				        echo "<td>
				        <a style='color:orange;' href='" . $siteurl . "edit-registration/" . $regRows['registration_id'] . "'><u>Edit</u></a>
    				    <a style='color:red;' href='" . $siteurl . "delete-registration/" . $regRows['registration_id'] . "'><u>Delete</u></a>
    				    </td>";
				    } else {
				        echo "<td>					
				        <a style='color:orange;' href='" . $siteurl . "edit-registration/" . $regRows['registration_id'] . "'><u>Edit</u></a>	
		        	    </td>";
				    }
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
				[50, 100, 250, 500, -1],
				[50, 100, 250, 500, 'All'],
			]
		});
	});

	$("a.payments").colorbox({
		onComplete: function() {

		}
	});
</script>