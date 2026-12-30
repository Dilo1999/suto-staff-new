<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Delete Annnual Fee:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existAnnualQuery = "SELECT * FROM annual_fee WHERE annualfee_id=:id LIMIT 1";
		$existAnnualSql = $db->prepare($existAnnualQuery);
		$existAnnualSql->execute(array(':id' => $_GET['id']));
		$existAnnualSqlCount = $existAnnualSql->rowCount();

		if ($existAnnualSqlCount == 0) {
			echo "<div class='alert-box alert'>AnnnualFee Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {
					$sql = $db->prepare("DELETE FROM annual_fee WHERE annualfee_id=:annualfee_id");
					$sql->execute(array(':annualfee_id' => $_GET['id']));

					echo "<div class='alert-box succes'>Deleted Successfully</div>";
					echo "<script>window.location='" . $siteurl . "/view-annualfee';</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existAnnualRows = $existAnnualSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existAnnualRows as $existAnnualRows) {
	?>
				<form name="myForm" action="" method="post">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							$productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
							$productSql = $db->prepare($productQuery);
							$productSql->execute(array(':product_id' => $existAnnualRows['product_id']));
							$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($productRows as $productRows) {
								echo "Model : " . $productRows['name'] . "<br><br>";
								echo "Engine # : " . $productRows['engine_no'] . "<br><br>";
								echo "Frame # : " . $productRows['frame_no'] . "<br><br>";
								echo "Color : " . $productRows['color'] . "<br><br>";
								echo "Remarks : " . $existAnnualRows['remarks'] . "<br><br>";
							}
							?>
						</div>
					</div>
					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to delete this annual fee ?</label>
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