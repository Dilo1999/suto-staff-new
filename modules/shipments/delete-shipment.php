<?php
if(!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
    <h3>Delete Shipment:</h3>
    <?php 
		if(isset($_GET['id'])) {
			$shipmentQuery = "SELECT * FROM shipments WHERE shipment_id=:shipment_id LIMIT 1";
			$shipmentSql = $db->prepare($shipmentQuery);
			$shipmentSql->execute(array(':shipment_id' => $_GET['id']));
			$shipmentCount = $shipmentSql->rowCount();
			
			if($shipmentCount == 0) {
			    echo "<div class='alert-box alert'>Shipment Not Found</div>";
			}
			else {
			    if(isset($_POST['submit'])) {
					try {
					    $shipmentQuery = $db->prepare("DELETE FROM shipments WHERE shipment_id=:shipment_id");
					    $shipmentQuery->execute(array(':shipment_id' => $_GET['id']));

						$productsQuery = $db->prepare("DELETE FROM products WHERE shipment_id=:shipment_id");
					    $productsQuery->execute(array(':shipment_id' => $_GET['id']));
					    
					    echo "<div class='alert-box succes'>Deleted Successfully</div>";
					    echo "<script>window.location='".$siteurl."/staff/view-shipment';</script>";
					    
					}Catch(PDOException $e) {
					    echo "<div class='alert-box alert'>".$e."</div>";
					}
			    }
			    
			    $shipmentRows = $shipmentSql->fetchAll(PDO::FETCH_ASSOC);
			    foreach($shipmentRows as $shipmentRows) {
			    ?>
    <form name="myForm" action="" method="post">

        <div class="rows">
            <div class="large-12 panel columns">
                <span>Shipment # : SH-<?php echo $shipmentRows['shipment_id']?></span><br>
                <span>Shipment Name : <?php echo $shipmentRows['shipment_name']?></span><br>
                <span>Container # : <?php echo $shipmentRows['container_number']?></span><br>
                <span>Shipment Date : <?php echo $shipmentRows['date']?></span><br>
                <span>Estimate Date : <?php echo $shipmentRows['estimated_date']?></span><br>
            </div>
        </div>
        <div class="rows">
            <div class="large-12 panel columns">
                <label for="">Are your sure you want to delete this shipment ?</label>
                <hr>
                <button type="submit" name="submit" class="button alert">Delete</button>
            </div>
        </div>
    </form>
    <?php 
	        }
	        }	
		}
	?>
</div>