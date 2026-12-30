<?php
if (!defined('direct')) {
	die('sorry');
}
?>
<div class="large-12 columns">
	<h1 class="large-12 columns">SALES DASHBOARD</h1>
	<hr>
	<div class="large-12 columns">
		<!--START STAFF-->
		<div class="large-4 stat-bx columns">
			<div class="stat-box lightgreen-bx">
				<h5>Cash Sale By You (This Month)</h5>
				<?php
				$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum
			FROM members as mem
			LEFT JOIN sales_staff as staff on mem.staff_referral = staff.fullname
			WHERE staff.id = '" . $_SESSION['staff_id'] . "' AND mem.type = 'cash' AND MONTH(mem.booked_date) = MONTH(CURRENT_DATE())";
				$q = $db->prepare($sql);
				$q->execute();
				$rows = $q->fetchAll(PDO::FETCH_ASSOC);
				foreach ($rows as $row) {
				?>
					<div class="number"><?php echo number_format($row['memCount'], 0); ?> Bikes | <?php echo number_format($row['memSum'], 0); ?> Total</div>
				<?php
				}
				?>
			</div>
		</div>
		<div class="large-4 stat-bx columns">
			<div class="stat-box lightblue-bx">
				<h5>Installment Sale By You (This Month)</h5>
				<?php
				$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum
			FROM members as mem
			LEFT JOIN sales_staff as staff on mem.staff_referral = staff.fullname
			WHERE staff.id = '" . $_SESSION['staff_id'] . "' AND mem.type = 'installment' AND MONTH(mem.booked_date) = MONTH(CURRENT_DATE())";
				$q = $db->prepare($sql);
				$q->execute();
				$rows = $q->fetchAll(PDO::FETCH_ASSOC);
				foreach ($rows as $row) {
				?>
					<div class="number"><?php echo number_format($row['memCount'], 0); ?> Bikes | <?php echo number_format($row['memSum'], 0); ?> Total</div>
				<?php
				}
				?>
			</div>
		</div>
		<div class="large-4 stat-bx columns">
			<div class="stat-box lightsalmon-bx">
				<h5>Total Sale By You (This Month)</h5>
				<?php

				$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum			
				FROM members as mem			
				LEFT JOIN sales_staff as staff on mem.staff_referral = staff.fullname
				WHERE staff.id = '" . $_SESSION['staff_id'] . "' AND MONTH(mem.booked_date) = MONTH(CURRENT_DATE())";
				$q = $db->prepare($sql);
				$q->execute();
				$rows = $q->fetchAll(PDO::FETCH_ASSOC);
				foreach ($rows as $row) {
				?>
					<div class="number"><?php echo number_format($row['memCount'], 0); ?> Bikes | <?php echo number_format($row['memSum'], 0); ?> Total</div>
				<?php
				}
				?>
			</div>
		</div>
		<!--END STAFF-->
	</div>
	<hr>
	<div class="large-6 columns">
		<?php

		$data_cash = array();
		$data_installment = array();
		try {

			$handle = $db->prepare("SELECT booked_date, type, agent_id, SUM(IF(type ='installment', min_advance, (sale_price - max_discount))) as amount 
			FROM members
			WHERE MONTH(booked_date) = MONTH(CURRENT_DATE()) AND YEAR(booked_date) = YEAR(CURRENT_DATE()) AND type ='cash' AND registered_by=:registered_by 
			GROUP BY WEEK(booked_date)");
			$handle->execute(array(':registered_by' => $_SESSION['staff_id']));
			$result = $handle->fetchAll(PDO::FETCH_ASSOC);

			foreach ($result as $row) {
				array_push($data_cash, array("label" => date('y-m-d', strtotime($row['booked_date'])), "y" => $row['amount']));
			}

			$handle = $db->prepare("SELECT booked_date, type, agent_id, SUM(IF(type ='installment', min_advance, (sale_price - max_discount))) as amount 
			FROM members
			WHERE MONTH(booked_date) = MONTH(CURRENT_DATE()) AND YEAR(booked_date) = YEAR(CURRENT_DATE()) AND type ='installment' AND registered_by=:registered_by 
			GROUP BY WEEK(booked_date)");
			$handle->execute(array(':registered_by' => $_SESSION['staff_id']));
			$result = $handle->fetchAll(PDO::FETCH_ASSOC);

			foreach ($result as $row) {
				array_push($data_installment, array("label" => date('y-m-d', strtotime($row['booked_date'])), "y" => $row['amount']));
			}
		} catch (\PDOException $ex) {
			print($ex->getMessage());
		}
		?>
		<div id="chartSales" style="height: 400px; width: 100%;">
		</div>
	</div>
	<div class="large-6 columns">
		<?php

		$data_cashpay = array();
		$data_installmentpay = array();
		try {

			$handle = $db->prepare("SELECT pay.payment_date, SUM(pay.amount) as amount
			FROM payments as pay
			RIGHT JOIN members as mem on pay.user = mem.id
			WHERE MONTH(pay.payment_date) = MONTH(CURRENT_DATE()) AND YEAR(pay.payment_date) = YEAR(CURRENT_DATE()) AND (pay.type != 'fine' OR pay.type != 'refund') AND mem.type = 'cash' AND pay.taken_by=:taken_by 
			GROUP BY WEEK(pay.payment_date)");
			$handle->execute(array(':taken_by' => $_SESSION['staff_id']));
			$result = $handle->fetchAll(PDO::FETCH_ASSOC);

			foreach ($result as $row) {
				array_push($data_cashpay, array("label" => date('y-m-d', strtotime($row['payment_date'])), "y" => $row['amount']));
			}

			$handle = $db->prepare("SELECT pay.payment_date, SUM(pay.amount) as amount
			FROM payments as pay
			RIGHT JOIN members as mem on pay.user = mem.id
			WHERE MONTH(pay.payment_date) = MONTH(CURRENT_DATE()) AND YEAR(pay.payment_date) = YEAR(CURRENT_DATE()) AND (pay.type != 'fine' OR pay.type != 'refund') AND mem.type = 'installment' AND pay.taken_by=:taken_by 
			GROUP BY WEEK(pay.payment_date)");
			$handle->execute(array(':taken_by' => $_SESSION['staff_id']));
			$result = $handle->fetchAll(PDO::FETCH_ASSOC);

			foreach ($result as $row) {
				array_push($data_installmentpay, array("label" => date('y-m-d', strtotime($row['payment_date'])), "y" => $row['amount']));
			}
		} catch (\PDOException $ex) {
			print($ex->getMessage());
		}
		?>
		<div id="chartCollections" style="height: 400px; width: 100%;">
		</div>
	</div>
	<hr>

	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>BOOKINGS BY YOU TO BE EXPIRED (7 DAYS):</legend>

			<table id="table_expire" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>Location</th>
						<th>Booked Date:</th>
						<th>Type</th>
						<th>Status</th>
						<th>Product:</th>
						<th>Customer:</th>
						<th>Booked By:</th>
						<th>Expire Date:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$memberQuery = "SELECT mem.*, loc.id as location_id, loc.name as showroom, pro.id as product_id, pro.name as model, pro.engine_no, pro.color, proloc.name as productLocation, staff.id as staff_id, staff.fullname as staff, mem.type, mem.status, mem.booking_expire_date, (NOW() + INTERVAL 3 DAY), cop.financer_name
					FROM members as mem
					JOIN locations as loc on mem.agent_id = loc.id
					JOIN products as pro on mem.product = pro.id
					JOIN locations as proloc on pro.agent_id = proloc.id
					JOIN sales_staff as staff on mem.registered_by = staff.id
					LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
					WHERE (mem.status = 'agreement_signed' OR mem.status = 'approved' OR mem.status = 'booked' OR mem.status = 'pending') AND 
					mem.type = 'corporate' AND  		
					mem.registered_by =:registered_by AND			
					mem.booking_expire_date BETWEEN NOW() AND (NOW() + INTERVAL 7 DAY)
					ORDER BY mem.booked_date DESC";

					$memberSql = $db->prepare($memberQuery);
					$memberSql->execute(array(':registered_by' => $_SESSION['staff_id']));
					$memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

					foreach ($memberRows as $memberRows) {
						echo "<tr>";
						echo "<td>{$memberRows['showroom']}</td>";

						echo "<td>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</td>";
						echo "<td style='text-transform: capitalize;'>{$memberRows['type']}</td>";
						echo "<td style='text-transform: capitalize;'>{$memberRows['status']}</td>";

						echo "<td style='color: blue;'>
						<a class='payments' href='" . $siteurl . "api.php?type=bookingprices&id=" . $memberRows['id'] . "'>{$memberRows['model']} - {$memberRows['engine_no']}
						<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['productLocation']}</p>                                 
						</td>";

						echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
						<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}";
						if ($memberRows['financer_name'] != "") {
							echo " ({$memberRows['financer_name']})";
						}
						echo "</p></td>";

						echo "<td>{$memberRows['staff']}</td>";
						echo "<td style='color: red; font-weight: bold;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . "</td>";
						echo "</tr>";
					}
					?>
				</tbody>
			</table>
		</fieldset>
	</div>

	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>BOOKINGS BY YOU (7 DAYS):</legend>

			<table id="bookings_table" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>Type</th>
						<th>Booked Date:</th>
						<th>Product:</th>
						<th>Customer:</th>
						<th>Booked By:</th>
						<th>Status</th>
						<th>Price/Advance:</th>
						<th>Paid Amount:</th>
						<th>Balance Amount:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$memberQuery = "SELECT mem.*, loc.id as location_id, loc.name as showroom, pro.id as product_id, pro.name as model, pro.engine_no, pro.color, proloc.name as productLocation, staff.id as staff_id, staff.fullname as staff, mem.type, mem.booking_expire_date, cop.financer_name
                	FROM members as mem
                	JOIN locations as loc on mem.agent_id = loc.id
                	JOIN products as pro on mem.product = pro.id
                	JOIN locations as proloc on pro.agent_id = proloc.id
                	JOIN sales_staff as staff on mem.registered_by = staff.id
                	LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
                	WHERE (mem.status = 'agreement_signed' OR mem.status = 'approved' OR mem.status = 'booked' OR mem.status = 'pending') AND 					
					mem.booking_expire_date BETWEEN NOW() AND (NOW() + INTERVAL 7 DAY) AND 
					mem.registered_by =:registered_by 
                	ORDER BY mem.booked_date DESC";

					$memberSql = $db->prepare($memberQuery);
					$memberSql->execute(array(':registered_by' => $_SESSION['staff_id']));
					$memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
					foreach ($memberRows as $memberRows) {
						$paid = 0;

						echo "<tr>";
						if ($memberRows['type'] == 'corporate') {
							$price = (float)$memberRows['sale_price'] - (float)$memberRows['max_discount'];
							$balance =  $price - $paid;

							echo "<td>
                    		<p class='radius warning label' style='color:white; background-color: purple; margin-bottom:0px;'>CORPORATE</p>
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>                    
                    		</td>";

							echo "<td>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</td>";
							echo "<td style='color: blue;'>
                    		<a class='payments' href='" . $siteurl . "api.php?type=bookingprices&id=" . $memberRows['id'] . "'>{$memberRows['model']} - {$memberRows['engine_no']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['productLocation']}</p>                                 
                    		</td>";

							echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}";
							if ($memberRows['financer_name'] != "") {
								echo " ({$memberRows['financer_name']})";
							}
							echo "</p></td>";
							echo "<td>{$memberRows['staff']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>{$memberRows['booking_expire_date']}</p>
                    		</td>";


							if ($memberRows['status'] == 'sold') {
								echo "<td><span class='radius success label'>SOLD</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'agreement_signed') {
								echo "<td><span class='radius success label'>SIGNED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'approved') {
								echo "<td><span class='radius success label'>APPROVED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'booked') {
								echo "<td><span class='radius warning label'>BOOKED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'pending') {
								echo "<td><span class='radius alert label'>PENDING</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'refunded') {
								echo "<td><span class='radius alert label'>REFUNDED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'expired') {
								echo "<td><span class='radius alert label'>EXPIRED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else {
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							}
						} else if ($memberRows['type'] == 'cash') {
							$price = (float)$memberRows['sale_price'] - (float)$memberRows['max_discount'];

							$payQuery = "SELECT sum(amount) as paidAmount
                    		FROM payments 
                    		WHERE user=:member_id and (type = 'first' || type = 'cash' || type = 'bookingfee')
                    		LIMIT 1";
							$paySql = $db->prepare($payQuery);
							$paySql->execute(array(':member_id' => $memberRows['id']));
							$payRows = $paySql->fetch(PDO::FETCH_ASSOC);
							$paid = (float)$payRows['paidAmount'];
							$balance =  $price - $paid;

							echo "<td>
                    		<p class='radius label' style='color:white; background-color: green; margin-bottom:0px;'>CASH</p>
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>                    
                    		</td>";

							echo "<td>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</td>";

							echo "<td style='color: blue;'>
                    		<a class='payments' href='" . $siteurl . "api.php?type=bookingprices&id=" . $memberRows['id'] . "'>{$memberRows['model']} - {$memberRows['engine_no']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['productLocation']}</p>                                 
                    		</td>";

							echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}";
							if ($memberRows['financer_name'] != "") {
								echo " ({$memberRows['financer_name']})";
							}
							echo "</p></td>";

							echo "<td>{$memberRows['staff']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>{$memberRows['booking_expire_date']}</p>
                    		</td>";

							if ($memberRows['status'] == 'sold') {
								echo "<td><span class='radius success label'>SOLD</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'agreement_signed') {
								echo "<td><span class='radius success label'>SIGNED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'approved') {
								echo "<td><span class='radius success label'>APPROVED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'booked') {
								echo "<td><span class='radius warning label'>BOOKED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'pending') {
								echo "<td><span class='radius alert label'>PENDING</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'refunded') {
								echo "<td><span class='radius alert label'>REFUNDED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'expired') {
								echo "<td><span class='radius alert label'>EXPIRED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else {
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							}
						} else {
							$price = (float)$memberRows['min_advance'];

							$payQuery = "SELECT sum(amount) as paidAmount
                    		FROM payments 
                    		WHERE user=:member_id and (type = 'first' || type = 'bookingfee')
                    		LIMIT 1";
							$paySql = $db->prepare($payQuery);
							$paySql->execute(array(':member_id' => $memberRows['id']));
							$payRows = $paySql->fetch(PDO::FETCH_ASSOC);
							$paid = (float)$payRows['paidAmount'];
							$balance =  $price - $paid;

							echo "<td>
                    		<p class='radius label' style='color:white; background-color: blue; margin-bottom:0px;'>INSTALLMENT</p>
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>                    
                    		</td>";

							echo "<td>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</td>";
							echo "<td style='color: blue;'>
                    		<a class='payments' href='" . $siteurl . "api.php?type=bookingprices&id=" . $memberRows['id'] . "'>{$memberRows['model']} - {$memberRows['engine_no']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['productLocation']}</p>                                 
                    		</td>";

							echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}";
							if ($memberRows['financer_name'] != "") {
								echo " ({$memberRows['financer_name']})";
							}
							echo "</p></td>";

							echo "<td>{$memberRows['staff']}
                    		<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>{$memberRows['booking_expire_date']}</p>
                    		</td>";

							if ($memberRows['status'] == 'sold') {
								echo "<td><span class='radius success label'>SOLD</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'agreement_signed') {
								echo "<td><span class='radius success label'>SIGNED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'approved') {
								echo "<td><span class='radius success label'>APPROVED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'booked') {
								echo "<td><span class='radius warning label'>BOOKED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'pending') {
								echo "<td><span class='radius alert label'>PENDING</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'refunded') {
								echo "<td><span class='radius alert label'>REFUNDED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else if ($memberRows['status'] == 'expired') {
								echo "<td><span class='radius alert label'>EXPIRED</span></td>";
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							} else {
								echo "<td>" . number_format($price, 2) . "</td>";
								echo "<td>" . number_format($paid, 2) . "</td>";
								if ($balance > 0) {
									echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
								} else {
									echo "<td >" . number_format($balance, 2) . "</td>";
								}
							}
						}
						echo "</tr>";
					}
					?>
				</tbody>
			</table>
		</fieldset>
	</div>

	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>COLLECTIONS BY YOU (7 DAYS):</legend>

			<table id="collection_table" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<td>Date</td>
						<td>Receipt #</td>
						<td>Type</td>
						<td>Mode</td>
						<td>Amount</td>
						<td>Taken by</td>
					</tr>
				</thead>
				<tbody>
					<?php
					$paymentQuery = "SELECT pay.*, staff.fullname
					FROM payments as pay
					LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
					WHERE pay.payment_date BETWEEN NOW() AND (NOW() + INTERVAL 7 DAY) AND 
					pay.taken_by=:taken_by
					ORDER BY pay.payment_date DESC";
					$paymentSql = $db->prepare($paymentQuery);
					$paymentSql->execute(array(':taken_by' => $_SESSION['staff_id']));
					$paymentRows = $paymentSql->fetchAll(PDO::FETCH_ASSOC);

					foreach ($paymentRows as $paymentRows) {
						echo "<tr>";
						echo "<td>" . $paymentRows['payment_date'] . "</td>";
						echo "<td>" . $paymentRows['id'] . "</td>";
						echo "<td>" . $paymentRows['type'] . "</td>";
						echo "<td>" . $paymentRows['method'] . "</td>";
						echo "<td>" . $paymentRows['amount'] . "</td>";
						echo "<td>" . $paymentRows['fullname'] . "</td>";
						echo "</tr>";
					}
					?>
				</tbody>
			</table>
		</fieldset>
	</div>
	<!--END TEAM-->


	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
	<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
	<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
	<script type="text/javascript" src="https://canvasjs.com/assets/script/canvasjs.min.js"></script>

	<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
	<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
	<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
	<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />


	<script type="text/javascript">
		$(document).ready(function() {
			$('#table_expire').DataTable({
				lengthChange: false,
				responsive: true,
				searching: false,
				scrollX: false,
				scrollY: '50vh',
				lengthMenu: [
					[-1],
					['All']
				]
			});

			$('#bookings_table').DataTable({
				lengthChange: false,
				responsive: true,
				searching: false,
				scrollX: false,
				scrollY: '50vh',
				lengthMenu: [
					[-1],
					['All']
				]
			});

			$('#collection_table').DataTable({
				lengthChange: false,
				responsive: true,
				searching: false,
				scrollX: false,
				scrollY: '50vh',
				lengthMenu: [
					[-1],
					['All']
				]
			});

			CanvasJS.addColorSet("litusColors", ["#008000", "#0000ff"]);

			var chartSales = new CanvasJS.Chart("chartSales", {
				animationEnabled: true,
				colorSet: "litusColors",
				title: {
					text: "THIS MONTH SALES BY YOUR TEAM (WEEKLY)"
				},
				axisY: {
					includeZero: true
				},
				legend: {
					cursor: "pointer",
					verticalAlign: "bottom",
					horizontalAlign: "center",
					itemclick: toggleDataSeries
				},
				data: [{
					type: "column",
					name: "CASH SALES",
					indexLabel: "{y}",
					yValueFormatString: "#0.##",
					showInLegend: true,
					dataPoints: <?php echo json_encode($data_cash, JSON_NUMERIC_CHECK); ?>
				}, {
					type: "column",
					name: "INSTALLMENT SALES",
					indexLabel: "{y}",
					yValueFormatString: "#0.##",
					showInLegend: true,
					dataPoints: <?php echo json_encode($data_installment, JSON_NUMERIC_CHECK); ?>
				}]
			});
			chartSales.render();

			var chartCollections = new CanvasJS.Chart("chartCollections", {
				animationEnabled: true,
				colorSet: "litusColors",
				title: {
					text: "THIS MONTH COLLECTION BY YOUR TEAM (WEEKLY)"
				},
				axisY: {
					includeZero: true
				},
				legend: {
					cursor: "pointer",
					verticalAlign: "bottom",
					horizontalAlign: "center",
					itemclick: toggleDataSeries
				},
				data: [{
					type: "column",
					name: "CASH COLLECTIONS",
					indexLabel: "{y}",
					yValueFormatString: "#0.##",
					showInLegend: true,
					dataPoints: <?php echo json_encode($data_cashpay, JSON_NUMERIC_CHECK); ?>
				}, {
					type: "column",
					name: "INSTALLMENT COLLECTIONS",
					indexLabel: "{y}",
					yValueFormatString: "#0.##",
					showInLegend: true,
					dataPoints: <?php echo json_encode($data_installmentpay, JSON_NUMERIC_CHECK); ?>
				}]
			});
			chartCollections.render();
		});

		function toggleDataSeries(e) {
			if (typeof(e.dataSeries.visible) === "undefined" || e.dataSeries.visible) {
				e.dataSeries.visible = false;
			} else {
				e.dataSeries.visible = true;
			}
			chart.render();
		}
	</script>

</div>