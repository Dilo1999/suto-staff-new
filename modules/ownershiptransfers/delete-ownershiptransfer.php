<?php
if(!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Delete Ownership Transfer:</h3>
	<?php 
		if(isset($_GET['id'])) {
			$existOwnQuery = "SELECT * FROM ownershiptransfer WHERE ownershiptransfer_id=:id LIMIT 1";
			$existOwnSql = $db->prepare($existOwnQuery);
			$existOwnSql->execute(array(':id' => $_GET['id']));
			$existOwnCount = $existOwnSql->rowCount();
			
			if($existOwnCount == 0) {
			    echo "<div class='alert-box alert'>Ownership Transfer Not Found</div>";
			}
			else {
			    if(isset($_POST['submit'])) {
					try {
					    
					    $sql = $db->prepare("DELETE FROM ownershiptransfer WHERE ownershiptransfer_id=:ownershiptransfer_id");
					    $sql->execute(array(':ownershiptransfer_id' => $_GET['id']));	  
					    
					    echo "<div class='alert-box succes'>Deleted Successfully</div>";
					    echo "<script>window.location='".$siteurl."/staff/view-ownershiptransfer';</script>";
					    
					}Catch(PDOException $e) {
					    echo "<div class='alert-box alert'>".$e."</div>";
					}
			    }
			    
			    $existOwnRows = $existOwnSql->fetchAll(PDO::FETCH_ASSOC);
			    foreach($existOwnRows as $existOwnRows) {
			    ?>
			    
			    <form name="myForm" action="" method="post">
			        
			        <div class="rows">
			            <div class="large-12 panel columns">
			                <?php 
			                $productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
			                $productSql = $db->prepare($productQuery);
			                $productSql->execute(array(':product_id' => $existOwnRows['product_id']));
			                $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
			                
			                foreach($productRows as $productRows) {
			                    echo "Model : ".$productRows['name']."<br><br>";
			                    echo "Engine # : ".$productRows['engine_no']."<br><br>";
			                    echo "Frame # : ".$productRows['frame_no']."<br><br>";
			                    echo "Color : ".$productRows['color']."<br><br>";			                  
			                    echo "Ref. #: ".$existOwnRows['reference']."<br><br>";
			                }
			                ?>
			            </div>
			        </div>
			        <div class="rows">
			            <div class="large-12 panel columns">
			                <label for="">Are your sure you want to delete this ownership transfer ?</label>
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
