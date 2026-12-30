<?php
if (!defined('direct')) {
	die('sorry');
}
?>
<div class="large-12 columns">

	<h1 class="large-12 columns">Welcome <?= $_SESSION['staffname']; ?> | SERVICE DASHBOARD</h1>
	<div class="large-6 stat-bx columns">
		<div class="stat-box lightgreen-bx">
			<h5>TOTAL RELEASED</h5>
			<?php
			$sql = "SELECT COUNT(id) as total FROM members WHERE dispatched = 'yes' AND released = 'yes'";
			$q = $db->prepare($sql);
			$q->execute();
			$rows = $q->fetchAll(PDO::FETCH_ASSOC);
			foreach ($rows as $row) {
			?>
				<div class="number"><?php echo number_format($row['total'], 0); ?></div>
			<?php
			}
			?>
		</div>
	</div>
	<div class="large-6 stat-bx columns">
		<div class="stat-box lightblue-bx">
			<h5>PENDING RELEASE</h5>
			<?php
			$sql = "SELECT COUNT(id) as total FROM members WHERE dispatched = 'yes' AND released = 'no'";
			$q = $db->prepare($sql);
			$q->execute();
			$rows = $q->fetchAll(PDO::FETCH_ASSOC);
			foreach ($rows as $row) {
			?>
				<div class="number"><?php echo number_format($row['total'], 0); ?></div>
			<?php
			}
			?>
		</div>
	</div>

</div>