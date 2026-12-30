<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Delete Roadworthiness:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existInsuranceQuery = "SELECT * FROM insurance WHERE insurance_id=:id LIMIT 1";
		$existInsuranceSql = $db->prepare($existInsuranceQuery);
		$existInsuranceSql->execute(array(':id' => $_GET['id']));
		$existInsuranceCount = $existInsuranceSql->rowCount();

		if ($existInsuranceCount == 0) {
			echo "<div class='alert-box alert'>Insurance Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {
					$sql = $db->prepare("DELETE FROM insurance WHERE insurance_id=:insurance_id");
					$sql->execute(array(':insurance_id' => $_GET['id']));

					echo "<div class='alert-box succes'>Deleted Successfully</div>";
					echo "<script>window.location='" . $siteurl . "/view-insurance';</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existInsuranceRows = $existInsuranceSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existInsuranceRows as $existInsuranceRows) {
	?>
				<form name="myForm" action="" method="post">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							$productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
							$productSql = $db->prepare($productQuery);
							$productSql->execute(array(':product_id' => $existInsuranceRows['product_id']));
							$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($productRows as $productRows) {
								echo "Model : " . $productRows['name'] . "<br><br>";
								echo "Engine # : " . $productRows['engine_no'] . "<br><br>";
								echo "Frame # : " . $productRows['frame_no'] . "<br><br>";
								echo "Color : " . $productRows['color'] . "<br><br>";
								echo "Remarks : " . $existInsuranceRows['remarks'] . "<br><br>";
							}
							?>
						</div>
					</div>
					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to delete this insurance ?</label>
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