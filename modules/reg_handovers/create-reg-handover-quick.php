<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Create Reg Hand Over-Quick Product:</h3>
	<?php
	

	if (isset($_GET['id'])) {
	    
	    $query = "SELECT product_id FROM member_products WHERE member_id=:memberId LIMIT 1";
		$querySql = $db->prepare($query);
		$querySql->execute(array(':memberId' => $_GET['id']));
		$queryCount = $querySql->rowCount();
		if ($queryCount == 0) {
			echo "<div class='alert-box alert'>Not Found</div>";
		} else {

			$queryRows = $querySql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($queryRows as $queryRows) {

				if (isset($_POST['submit'])) {

					try {

						$regQuery = "INSERT INTO reg_handovers(product_id, member_id, created_date, created_by) VALUES(:product_id, :member_id, :created_date, :created_by)";
						$regSql = $db->prepare($regQuery);
						$regSql->execute(array(
							':product_id' => $queryRows['product_id'],
							':member_id' => $_GET['id'],
							':created_date' => date("Y-m-d H:i:s"),
							':created_by' => $_SESSION['staffname']
						));
						
						$lastRegId = $db->lastInsertId();
						echo "<script>window.location.href ='" . $siteurl . "print_reghandover/{$lastRegId}';</script>";
						
					} catch (PDOException $e) {
						echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
					}
				}	?>

				<form action="" method="post">
					<div class='large-12 columns' id="info-box"></div>

					<div class="large-12 panel columns">
						<div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
						<button type="submit" name="submit" class="button highlight radius">Quick Create</button>
					</div>
				</form>
	<?php
			}
		}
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