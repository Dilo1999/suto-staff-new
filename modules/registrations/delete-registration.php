<?php
if(!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Delete Registration:</h3>
	<?php 
		if(isset($_GET['id'])) {
			$existRegQuery = "SELECT * FROM registrations WHERE registration_id=:id LIMIT 1";
			$existRegSql = $db->prepare($existRegQuery);
			$existRegSql->execute(array(':id' => $_GET['id']));
			$existRegRowCount = $existRegSql->rowCount();
			
			if($existRegRowCount == 0) {
			    echo "<div class='alert-box alert'>Registration Not Found</div>";
			}
			else {
			    if(isset($_POST['submit'])) {
					try {
					    
					    $sql = $db->prepare("DELETE FROM registrations WHERE registration_id=:registration_id");
					    $sql->execute(array(':registration_id' => $_GET['id']));
					    
					    $existRegRows = $existRegSql->fetchAll(PDO::FETCH_ASSOC);
					    foreach($existRegRows as $existRegRows) {
					        
					        $updateProductSql = $db->prepare("UPDATE products SET registration_number=:registration_number WHERE id=:product_id LIMIT 1");
					        $updateProductSql->execute(array(
					            ':registration_number' => $registration_number,			
					            ':product_id' => $existRegRows['product_id']));
					    }
					    
					    echo "<div class='alert-box succes'>Deleted Successfully</div>";
					    echo "<script>window.location='".$siteurl."/staff/view-registration';</script>";
					    
					}Catch(PDOException $e) {
					    echo "<div class='alert-box alert'>".$e."</div>";
					}
			    }
			    
			    $existRegRows = $existRegSql->fetchAll(PDO::FETCH_ASSOC);
			    foreach($existRegRows as $existRegRows) {
			    ?>
			    
			    <form name="myForm" action="" method="post">
			        
			        <div class="rows">
			            <div class="large-12 panel columns">
			                <?php 
			                $productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
			                $productSql = $db->prepare($productQuery);
			                $productSql->execute(array(':product_id' => $existRegRows['product_id']));
			                $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
			                
			                foreach($productRows as $productRows) {
			                    echo "Model : ".$productRows['name']."<br><br>";
			                    echo "Engine # : ".$productRows['engine_no']."<br><br>";
			                    echo "Frame # : ".$productRows['frame_no']."<br><br>";
			                    echo "Color : ".$productRows['color']."<br><br>";
			                    echo "Reg. #: ".$existRegRows['registration_number']."<br><br>";
			                    echo "Ref. #: ".$existRegRows['reference']."<br><br>";
			                }
			                ?>
			            </div>
			        </div>
			        <div class="rows">
			            <div class="large-12 panel columns">
			                <label for="">Are your sure you want to delete this registration ?</label>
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
