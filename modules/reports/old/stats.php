<?php 
if(!defined('direct')) {
    die('Sorry No More');
}
?>

<div class="row">
    <div class="large-12 medium-12 small-12 columns">
        <h2><i class="icon-pie"></i> Your Statistics</h2>
        <span class="label success radius"><?=$_SESSION['staffname'];?></span>
    </div>
</div>

<div class="row">
    <div onclick="my_payments('my-payments');" class="large-2 medium-3 small-6 left columns text-center circle radius">
    <?php 
    $sql = "SELECT COUNT(*) as total FROM payments WHERE taken_by=:taken";
    $q = $db->prepare($sql);
    $q->execute(array(':taken' => $_SESSION['staff_id']));
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $rows) {
    ?>
    <h2><?php echo $rows['total'];?></h2>
    <div>PAYMENTS</div>
    <?php } ?>
    </div>
    <div onclick="my_payments('my-cash');" class="large-2 medium-3 small-6 circle-green left columns text-center circle radius">
    <?php 
    $sql = "SELECT COUNT(*) as total FROM payments WHERE type=:type AND taken_by=:taken";
    $type = "cash";
    $q = $db->prepare($sql);
    $q->execute(array(':taken' => $_SESSION['staff_id'], ':type' => $type));
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $rows) {
    ?>
    <h2><?php echo $rows['total'];?></h2>
    <?php } ?>
			<div>CASH SALES</div>
		</div>

		<div class="large-2 medium-3 small-6 left columns text-center circle circle-purple radius">
			<?php 
			$sql = "SELECT COUNT(*) as total FROM members WHERE type=:type AND registered_by=:taken";
			$type = "installment";
					$q = $db->prepare($sql);
					$q->execute(
						array(':taken' => $_SESSION['staff_id'], ':type' => $type
							));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach($rows as $rows) {
						?>
			<h2><?php echo $rows['total'];?></h2>
			<?php } ?>
			<div>CUSTOMERS</div>
		</div>

		<div class="large-2 medium-3 small-6 left columns text-center circle radius">
			<?php 
			$sql = "SELECT COUNT(*) as total FROM installments WHERE taken_by=:taken";
			
					$q = $db->prepare($sql);
					$q->execute(
						array(':taken' => $_SESSION['staff_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach($rows as $rows) {
						?>
			<h2><?php echo $rows['total'];?></h2>
			<?php } ?>
			<div>INSTALLMENTS</div>
		</div>

		<div class="large-2 medium-3 small-6 left columns text-center circle circle-red radius">
			<?php 
			$sql = "SELECT SUM(amount) as total FROM payments WHERE taken_by=:taken";
			$type = "cash";
					$q = $db->prepare($sql);
					$q->execute(
						array(':taken' => $_SESSION['staff_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach($rows as $rows) {
						?>
			<h2><?php echo $rows['total'];?></h2>
			<div>SALES</div>
			<?php } ?>
		</div>

		<div id="ajaxResult" class="large-12 columns"></div>
	</div>

<script>
function my_payments(type) {
    var id = "1";
    $.get('<?php echo $siteurl;?>api.php', {
        'id': id,
        'type': type
        }, function(data) {
            $("#ajaxResult").html(data);
        });
}
</script>