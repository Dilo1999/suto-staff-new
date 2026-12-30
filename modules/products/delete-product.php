<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Delete Product:</h3>
	<?php
	if (isset($_GET['id'])) {
		$existProductQuery = "SELECT * FROM products WHERE id=:id LIMIT 1";
		$existProductSql = $db->prepare($existProductQuery);
		$existProductSql->execute(array(':id' => $_GET['id']));
		$existProductCount = $existProductSql->rowCount();

		if ($existProductCount == 0) {
			echo "<div class='alert-box alert'>Product not found...!</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {

					$deleteSql = $db->prepare("DELETE FROM products WHERE id=:id");
					$deleteSql->execute(array(':id' => $_GET['id']));
					echo "<div class='alert-box succes'>Deleted Successfully</div>";
					echo "<script>window.location='" . $siteurl . "/staff/view-products';</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existProductRows = $existProductSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existProductRows as $existProductRows) {
	?>
				<form name="myForm" action="" method="post">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							echo "Model : " . $existProductRows['name'] . "<br><br>";
							echo "Engine # : " . $existProductRows['engine_no'] . "<br><br>";
							echo "Frame # : " . $existProductRows['frame_no'] . "<br><br>";
							echo "Color : " . $existProductRows['color'] . "<br><br>";
							echo "Remarks : " . $existProductRows['remarks'] . "<br><br>";
							?>
						</div>
					</div>
					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to delete this product ?</label>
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