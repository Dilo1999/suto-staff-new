<?php
if(!defined('direct')) {
    die('Sorry no direct access');
}
// if (!preg_match("/root/", $_SESSION['user_level']) or !preg_match("/admin/", $_SESSION['user_level']) or !preg_match("/supervisor/", $_SESSION['user_level']))
// {
// 	die('Sorry no direct access');
// }
?>

<div class="large-12 columns">
    <h4>APPROVE CUSTOMERS</h4>
    <table id="example" class="display nowrap" style="width:100%; overflow-x: scroll;">
        <thead>
            <tr>
                <th>Date:</th>
                <th>Name:</th>
                <th>Contact #:</th>
                <th>Id #:</th>
                <th>Product:</th>
                <th>Adv. Payment:</th>
                <th>Duration:</th>
                <th>Booked By:</th>
                <th>Actions:</th>
            </tr>
        </thead>
        <tbody>
            <?php       
			$memberQuery = "SELECT * FROM members WHERE status='pending' AND type='Installment' ORDER by id ASC";
            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute();
            $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
            foreach($memberRows as $memberRows) {
                echo "<tr>";
                echo "<td>".$memberRows['date']."</td>";				    
				echo "<td><a class='payments' href='".$siteurl."api.php?type=customer&id=".$memberRows['id']."'>".$memberRows['fullname']."</a></td>";  
				echo "<td>".$memberRows['contact_no']."</td>";	
				echo "<td>".$memberRows['id_no']."</td>";	

				$productQuery = "SELECT * FROM products WHERE id='".$memberRows['product']."' LIMIT 1";
				$productSql = $db->prepare($productQuery);
				$productSql->execute();
				$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
				foreach($productRows as $productRows) {
					echo "<td><a class='payments' href='".$siteurl."api.php?type=product&id=".$memberRows['product']."'>".$productRows['name']." - ".$productRows['engine_no']."</a></td>";
				}

				echo "<td>".$memberRows['advance']."</td>";	
				echo "<td>".$memberRows['installment_duration']."</td>";	
				
				$staffQuery = "SELECT * FROM sales_staff WHERE id='".$memberRows['registered_by']."' LIMIT 1";
				$staffSql = $db->prepare($staffQuery);
				$staffSql->execute();
				$staffCount = $staffSql->rowCount();

				if($staffCount > 0) {
					$staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
					foreach($staffRows as $staffRows) {
						echo "<td>".$staffRows['fullname']."</td>";	
					}
				}
				else
				{
					echo "<td></td>";	
				}			

				echo "<td>
				<a class='radius success label payments' style='color:white'  href='".$siteurl."api.php?type=approve&id=".$memberRows['id']."'>Approve</a>
				<a class='radius alert label payments' href='".$siteurl."api.php?type=release&id=".$memberRows['id']."'>Remove</a>
				</td>";
                echo "</tr>";
            }            
            ?>
        </tbody>
    </table>
</div>

<script src="<?php echo $siteurl;?>javascripts/jquery.colorbox-min.js"></script>
<script src="<?php echo $siteurl;?>javascripts/search.js"></script>
<script src="<?php echo $siteurl;?>javascripts/table.js"></script>
<script src="<?php echo $siteurl;?>javascripts/jquery.simple-dtpicker.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
$(document).ready(function() {
    var table = $('#example').DataTable({
        responsive: true,
        scrollX: true,
        lengthMenu: [
            [100, 250, -1],
            [100, 250, 'All'],
        ],
    });
});
</script>