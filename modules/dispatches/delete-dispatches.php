<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h4>Delete Violation:</h4>
	<?php
	if (isset($_GET['id'])) {
		$existQuery = "SELECT * FROM violation WHERE violation_id=:id LIMIT 1";
		$existSql = $db->prepare($existQuery);
		$existSql->execute(array(':id' => $_GET['id']));
		$existCount = $existSql->rowCount();

		if ($existCount == 0) {
			echo "<div class='alert-box alert'>Violation Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {

					$sql = $db->prepare("DELETE FROM violation WHERE violation_id=:violation_id");
					$sql->execute(array(':violation_id' => $_GET['id']));

					echo "<div class='alert-box succes'>Deleted Successfully</div>";
					echo "<script>window.location='" . $siteurl . "/staff/view-violation';</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$existRows = $existSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($existRows as $existRows) {
	?>

				<form name="myForm" action="" method="post">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							$productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
							$productSql = $db->prepare($productQuery);
							$productSql->execute(array(':product_id' => $existRows['product_id']));
							$productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

							foreach ($productRows as $productRows) {
								echo "Model : " . $productRows['name'] . "<br><br>";
								echo "Engine # : " . $productRows['engine_no'] . "<br><br>";
								echo "Frame # : " . $productRows['frame_no'] . "<br><br>";
								echo "Color : " . $productRows['color'] . "<br><br>";
								echo "Violation Date #: " . $existRows['violation_date'] . "<br><br>";
								echo "Ref. #: " . $existRows['reference'] . "<br><br>";
							}
							?>
						</div>
					</div>
					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to delete this violation ?</label>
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