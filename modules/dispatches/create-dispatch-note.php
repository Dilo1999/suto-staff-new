<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Create Dispatch Note:</h3>
	<?php
	if (isset($_GET['id'])) {
		$memberQuery = "SELECT loc.name as locationName, 
        mem.booked_date, mem.id_no, mem.fullname, mem.contact_no, mem.address, mem.type, mem.conditions,
        pro.name as model, pro.engine_no, pro.frame_no, pro.color, pro.registration_number,
        modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id        
        FROM members as mem        
        LEFT JOIN member_products as mempro on mem.id=mempro.member_id
        LEFT JOIN products as pro on mempro.product_id=pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN models as modl on mem.model_id = modl.model_id 
        WHERE mem.id=:member_id LIMIT 1";

		$memberSql = $db->prepare($memberQuery);
		$memberSql->execute(array(':member_id' => $_GET['id']));
		$memberCount = $memberSql->rowCount();

		if ($memberCount == 0) {
			echo "<div class='alert-box alert'>Record Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {
				try {

					$dispatched_date = ($_POST['dispatched_date']);

					$memberSql = $db->prepare("UPDATE members SET dispatched=:dispatched, dispatched_date=:dispatched_date, dispatched_by=:dispatched_by WHERE id=:id LIMIT 1");
					$memberSql->execute(array(
						':dispatched' => 'yes',
						':dispatched_date' => $dispatched_date,
						':dispatched_by' => $_SESSION['staff_id'],
						':id' => $_GET['id']
					));
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}

				echo "<div class='alert-box succes'>Dispatch Note Created Successfully</div>";
				echo "<script>window.location='" . $siteurl . "/staff/view-dispatches';</script>";
			}

			$memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($memberRows as $memberRows) {
	?>
				<form name="myForm" action="" method="post">

					<div class="rows">
						<div class="large-12 panel columns">
							<div class="large-3 columns">
								<legend>SALE DETAILS</legend>
								<span>Booked Date : <b><?php echo date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) ?></b></span><br>
								<span>Location : <b><?php echo $memberRows['locationName'] ?></b></span><br>
								<span>Type : <b><?php echo $memberRows['type'] ?></b></span>
							</div>
							<div class="large-3 columns">
								<legend>CUSTOMER DETAILS</legend>
								<span>ID Card # : <b><?php echo $memberRows['id_no'] ?></b></span><br>
								<span>Full Name : <b><?php echo $memberRows['fullname'] ?></b></span><br>
								<span>Contact # : <b><?php echo $memberRows['contact_no'] ?></b></span>
							</div>

							<?php
							if (empty($payRows['member_product_id'])) {
							?>
								<div class="large-6 columns">
									<legend>MODEL DETAILS</legend>
									<span>Model : <b><?php echo $memberRows['model_name'] ?></b></span><br>
									<span>Year : <b><?php echo $memberRows['model_year'] ?></b></span><br>
									<span>Color # : <b><?php echo $memberRows['model_color'] ?></b></span><br>
									<span></span>
								</div>
							<?php
							} else {
							?>
								<div class="large-6 columns">
									<legend>CYCLE DETAILS</legend>
									<span>Model : <b><?php echo $memberRows['name'] ?></b></span><br>
									<span>Engine # : <b><?php echo $memberRows['engine_no'] ?></b></span><br>
									<span>Frame # : <b><?php echo $memberRows['frame_no'] ?></b></span><br>
									<span>Location : <b><?php echo $memberRows['locationName'] ?></b></span>
								</div>
							<?php
							}
							?>

						</div>
					</div>


					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Dispatch Date:</label>
							<input type="text" name="dispatched_date" id="dispatched_date">
						</div>
					</div>

					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to create dispatch note ?</label>
							<div class="alert-box info radius">Created By: <?php echo $_SESSION['staffname']; ?></div>
							<div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
							<button type="submit" name="submit" class="button highlight radius">Create</button>
						</div>
					</div>
				</form>
	<?php
			}
		}
	}
	?>
</div>


<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>

<script type="text/javascript">
	$(document).ready(function() {

		$('*[name=dispatched_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});
	});
</script>