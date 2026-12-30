<?php
if (!defined('direct')) {
  die('Sorry');
} ?>
<div class="row">
	<h3>Dispatch Release:</h3>
	<?php if (isset($_GET['id'])) {
   $memberQuery = "SELECT loc.name as locationName,
        mem.booked_date, mem.id_no, mem.fullname, mem.contact_no, mem.address, mem.type, mem.sale_type, mem.conditions, mem.zone, mem.sale_price, mem.max_discount, mem.max_discount, mem.installment_duration, mem.financial_charge,
		pro.id as product_id, pro.name as model, pro.engine_no, pro.frame_no, pro.color, pro.registration_number,
        modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id
        FROM members as mem
        LEFT JOIN member_products as mempro on mem.id=mempro.member_id
        LEFT JOIN products as pro on mempro.product_id=pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN models as modl on mem.model_id = modl.model_id
        WHERE mem.id=:member_id
		LIMIT 1";

   $memberSql = $db->prepare($memberQuery);
   $memberSql->execute([':member_id' => $_GET['id']]);
   $memberCount = $memberSql->rowCount();

   if ($memberCount == 0) {
     echo "<div class='alert-box alert'>Record Not Found</div>";
   } else {
     $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
     foreach ($memberRows as $memberRows) {
       if (isset($_POST['submit'])) {
         $delivery_date = $_POST['delivery_date'];
         $delivered_to = $_POST['delivered_to'];
         $delivered_id = $_POST['delivered_id'];
         $delivered_contact = $_POST['delivered_contact'];
         $delivered_address = $_POST['delivered_address'];
         $zone = $_POST['zone'];
         $released_by = $_SESSION['staff_id'];

         try {
           if ($memberRows['sale_type'] == 'fullcash') {
             $memberSql = $db->prepare(
               'UPDATE members SET released=:released, released_by=:released_by, released_date=:released_date, released_to=:released_to, released_id=:released_id, released_contact=:released_contact, released_address=:released_address, zone=:zone, status=:status  WHERE id=:id LIMIT 1'
             );
             $memberSql->execute([
               ':released' => 'yes',
               ':released_by' => $_SESSION['staff_id'],
               ':released_date' => $delivery_date,
               ':released_to' => $delivered_to,
               ':released_id' => $delivered_id,
               ':released_contact' => $delivered_contact,
               ':released_address' => $delivered_address,
               ':zone' => $zone,
               ':status' => 'sold',
               ':id' => $_GET['id'],
             ]);

             echo "<div class='alert-box succes'>Cycle Released Successfully & Booking Converted to Cash Sale Successfully</div>";
           } else {
             $product_id = $memberRows['product_id'];
             $sale_price = (float) $memberRows['sale_price'];
             $max_discount = (float) $memberRows['max_discount'];
             $installment_duration = (int) $memberRows['installment_duration'];

             $checkinstallmentQuery = 'SELECT * FROM installments WHERE user=:member_id AND product_id=:product_id LIMIT 1';
             $checkinstallmentSql = $db->prepare($checkinstallmentQuery);
             $checkinstallmentSql->execute([':member_id' => $_GET['id'], ':product_id' => $product_id]);
             $checkinstallmentCount = $checkinstallmentSql->rowCount();
             if ($checkinstallmentCount > 0) {
               echo "<div class='alert-box alert'>Cycle already binded to this customer...!</div>";
             } else {
               $paySumQuery = "SELECT sum(amount) as amount FROM payments
								WHERE (type='first' OR type='bookingfee' OR type='additionaladvance') AND user=:member_id
								LIMIT 1";

               $paySumSql = $db->prepare($paySumQuery);
               $paySumSql->execute([':member_id' => $_GET['id']]);
               $paidTotal = (float) $paySumSql->fetch(PDO::FETCH_OBJ)->amount;

               $after_discount = (float) $sale_price - (float) $max_discount;
               $subTotal = $after_discount - $paidTotal;

               $installmentCharge = 0;
               if ($memberRows['financial_charge'] == 'yes') {
                 $installmentCharge = $subTotal * 0.025;
               }

               $totalInstallmentCharge = $installmentCharge * $installment_duration;
               $finalPrice = $totalInstallmentCharge + $subTotal;
               $monthlyPaymentFinal = $finalPrice / $installment_duration;

               $date = strtotime('+1 month', strtotime($delivery_date));
               $next_due_date = date('Y-m-d H:i:s', $date);

               $installmentQuery = "INSERT INTO installments(product_id, first_payment, balance, next_due_date, monthly_payment, date, user, status, duration, installment_type, taken_by, agent_id, final_amount, principle_amount)
								VALUES (:product_id, :first_payment, :balance, :next_due_date, :monthly_payment, :date, :user, :status, :duration, :installment_type, :taken_by, :agent_id, :final_amount, :principle_amount)";
               $installmentSql = $db->prepare($installmentQuery);

               $installmentSql->execute([
                 ':product_id' => $product_id,
                 ':first_payment' => $paidTotal,
                 ':balance' => $finalPrice,
                 ':next_due_date' => $next_due_date,
                 ':monthly_payment' => $monthlyPaymentFinal,
                 ':date' => $delivery_date,
                 ':user' => $_GET['id'],
                 ':status' => 'active',
                 ':duration' => $installment_duration,
                 ':installment_type' => 'basic',
                 ':taken_by' => $_SESSION['staff_id'],
                 ':agent_id' => $_SESSION['agent_id'],
                 ':final_amount' => $after_discount,
                 ':principle_amount' => $subTotal,
               ]);
               $lastInstallment = $db->lastInsertId();

               $memberSql = $db->prepare("UPDATE members
								SET released=:released, released_by=:released_by, released_date=:released_date, released_to=:released_to, released_id=:released_id, released_contact=:released_contact, released_address=:released_address, zone=:zone, status=:status
								WHERE id=:member_id
								LIMIT 1");

               $memberSql->execute([
                 ':released' => 'yes',
                 ':released_by' => $_SESSION['staff_id'],
                 ':released_date' => $delivery_date,
                 ':released_to' => $delivered_to,
                 ':released_id' => $delivered_id,
                 ':released_contact' => $delivered_contact,
                 ':released_address' => $delivered_address,
                 ':zone' => $zone,
                 ':status' => 'sold',
                 ':member_id' => $_GET['id'],
               ]);

               $checkpaymentQuery = 'SELECT * FROM payments WHERE user=:member_id';
               $checkpaymentSql = $db->prepare($checkpaymentQuery);
               $checkpaymentSql->execute([':member_id' => $_GET['id']]);
               $checkpaymentCount = $checkpaymentSql->rowCount();
               if ($checkpaymentCount > 0) {
                 $checkpaymentRows = $checkpaymentSql->fetchAll(PDO::FETCH_ASSOC);
                 foreach ($checkpaymentRows as $checkpaymentRows) {
                   $updatePaymentSql = $db->prepare('UPDATE payments SET installment_id=:installment_id WHERE id=:id');
                   $updatePaymentSql->execute([
                     ':installment_id' => $lastInstallment,
                     ':id' => $checkpaymentRows['id'],
                   ]);
                 }
               }

               $checkpayMastertQuery = 'SELECT * FROM payment_master WHERE user=:member_id';
               $checkpayMastertSql = $db->prepare($checkpayMastertQuery);
               $checkpayMastertSql->execute([':member_id' => $_GET['id']]);
               $checkpayMastertCount = $checkpayMastertSql->rowCount();
               if ($checkpayMastertCount > 0) {
                 $checkpayMasterRows = $checkpayMastertSql->fetchAll(PDO::FETCH_ASSOC);
                 foreach ($checkpayMasterRows as $checkpayMasterRows) {
                   $updatePayMasterSql = $db->prepare('UPDATE payment_master SET installment_id=:installment_id WHERE id=:id');
                   $updatePayMasterSql->execute([
                     ':installment_id' => $lastInstallment,
                     ':id' => $checkpaymentRows['id'],
                   ]);
                 }
               }

               echo "<div class='alert-box succes'>Cycle Released Successfully & Booking Converted to Installment Sale Successfully</div>";
             }
           }

           //RELEASE OLD PRODUCT AND OLD MEMBER STATUS CHANGE//
           $productQuery = 'UPDATE products SET status=:status, booked=:booked, user=:member_id, booked_date=:booked_date WHERE id=:product_id';
           $productSql = $db->prepare($productQuery);
           $productSql->execute([
             ':status' => 'sold',
             ':booked' => 'yes',
             ':member_id' => $_GET['id'],
             ':booked_date' => $memberRows['booked_date'],
             ':product_id' => $memberRows['product_id'],
           ]);

           echo "<script>window.location='" . $siteurl . "/staff/view-dispatches';</script>";
         } catch (PDOException $e) {
           echo "<div class='alert-box alert'>" . $e . '</div>';
         }
       } ?>
				<form name="myForm" action="" method="post">
					<div class="rows">
						<div class="large-12 panel columns">
							<div class="large-3 columns">
								<legend>SALE DETAILS</legend>
								<span>Booked Date : <b><?php echo date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])); ?></b></span><br>
								<span>Location : <b><?php echo $memberRows['locationName']; ?></b></span><br>
								<span>Type : <b><?php echo $memberRows['type']; ?></b></span><br>
								<span>Sale Type : <b><?php echo $memberRows['sale_type']; ?></b></span><br>
								<span>Zone : <b><?php echo $memberRows['zone']; ?></b></span>
							</div>
							<div class="large-3 columns">
								<legend>CUSTOMER DETAILS</legend>
								<span>ID Card # : <b><?php echo $memberRows['id_no']; ?></b></span><br>
								<span>Full Name : <b><?php echo $memberRows['fullname']; ?></b></span><br>
								<span>Contact # : <b><?php echo $memberRows['contact_no']; ?></b></span><br>
								<span>Address : <b><?php echo $memberRows['address']; ?></b></span>
							</div>

							<?php if (empty($payRows['member_product_id'])) { ?>
								<div class="large-6 columns">
									<legend>MODEL DETAILS</legend>
									<span>Model : <b><?php echo $memberRows['model_name']; ?></b></span><br>
									<span>Year : <b><?php echo $memberRows['model_year']; ?></b></span><br>
									<span>Color # : <b><?php echo $memberRows['model_color']; ?></b></span><br>
									<span></span>
								</div>
							<?php } else { ?>
								<div class="large-6 columns">
									<legend>CYCLE DETAILS</legend>
									<span>Model : <b><?php echo $memberRows['name']; ?></b></span><br>
									<span>Engine # : <b><?php echo $memberRows['engine_no']; ?></b></span><br>
									<span>Frame # : <b><?php echo $memberRows['frame_no']; ?></b></span><br>
									<span>Location : <b><?php echo $memberRows['locationName']; ?></b></span>
								</div>
							<?php } ?>

						</div>
					</div>

					<div class="rows">
						<div class="large-6 panel columns">
							<label for="">Delivery Date:</label>
							<input type="text" name="delivery_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
							<label for="">Delivered to: (Name)</label>
							<input type="text" name="delivered_to" value="<?php echo $memberRows['fullname']; ?>">
							<label for="">Id Card:</label>
							<input type="text" name="delivered_id" value="<?php echo $memberRows['id_no']; ?>">
						</div>
						<div class="large-6 panel columns">
							<label for="">Contact:</label>
							<input type="text" name="delivered_contact" value="<?php echo $memberRows['contact_no']; ?>">
							<label for="">Address</label>
							<input type="text" name="delivered_address" value="<?php echo $memberRows['address']; ?>">
							<label for="">Zone</label>
							<input type="text" name="zone" value="<?php echo $memberRows['zone']; ?>">
						</div>
					</div>

					<div class="rows">
						<div class="large-12 panel columns">
							<label for="">Are your sure you want to relase cycle ?</label>
							<div class="alert-box info radius">Released By: <?php echo $_SESSION['staffname']; ?></div>
							<div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
							<button type="submit" name="submit" class="button highlight radius">Release</button>
						</div>
					</div>
				</form>
	<?php
     }
   }
 } ?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>

<script type="text/javascript">
	$(document).ready(function() {

		$('*[name=delivery_date]').appendDtpicker({
			current: new Date(),
			dateFormat: "YYYY-MM-DD",
			dateOnly: true,
			closeOnSelected: true,
		});

	});
</script>
