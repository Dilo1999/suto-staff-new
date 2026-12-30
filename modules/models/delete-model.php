<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Delete Model:</h3>
	<?php
	if (isset($_GET['id'])) {
		$modelQuery = "SELECT * FROM models WHERE model_id=:model_id LIMIT 1";
		$modelSql = $db->prepare($modelQuery);
		$modelSql->execute(array(':model_id' => $_GET['id']));
		$modelCount = $modelSql->rowCount();

		if ($modelCount == 0) {
			echo "<div class='alert-box alert'>Model Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {
					$sql = $db->prepare("DELETE FROM models WHERE model_id=:model_id");
					$sql->execute(array(':model_id' => $_GET['id']));

					echo "<div class='alert-box succes'>Deleted Successfully</div>";
					echo "<script>window.history.go(-2);</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}

			$modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($modelRows as $modelRows) {
	?>
				<form name="myForm" action="" method="post">

					<div class="rows">
						<div class="large-12 panel columns">
							<?php
							echo "Model : " . $modelRows['model_name'] . "<br><br>";
							echo "Year : " . $modelRows['built_year'] . "<br><br>";
							echo "Color : " . $modelRows['color'] . "<br><br>";
							echo "Sale Price : " . $modelRows['sale_price'] . "<br><br>";
							echo "Min Advance : " . $modelRows['min_advance'] . "<br><br>";
							echo "Max Discount : " . $modelRows['max_discount'] . "<br><br>";
							?>
						</div>
					</div>
					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to delete this model ?</label>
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