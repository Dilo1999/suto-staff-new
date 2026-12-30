<?php
if (!defined('direct')) {
	die('sorry');
}
?>
<div class="large-12 columns">
	<h1 class="large-12 columns">SUPERVISOR DASHBOARD</h1>

	<hr>
	<!--START STAFF-->
	<div class="large-6 columns">
		<fieldset style=" color: blue;">
			<legend>INDIVIDUAL PERFORMANCE FOR PAST MONTH:</legend>
			<hr>
			<table style='width:100%;'>
				<tr style='background-color: beige;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, staff.fullname
					FROM members as mem
					LEFT JOIN sales_staff as staff on mem.staff_referral = staff.fullname
					WHERE mem.type = 'cash' AND staff.id =:staff_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':staff_id' => $_SESSION['staff_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>CASH SALE'S BY : " . $rows['fullname'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
				</tr>
				<tr style='background-color: beige;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, staff.fullname
					FROM members as mem
					LEFT JOIN sales_staff as staff on mem.staff_referral = staff.fullname
					WHERE mem.type = 'installment' AND staff.id =:staff_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':staff_id' => $_SESSION['staff_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>INSTALLMENT SALE'S BY : " . $rows['fullname'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
				</tr>
				<tr style='background-color: beige;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, staff.fullname
					FROM members as mem
					LEFT JOIN sales_staff as staff on mem.staff_referral = staff.fullname
					WHERE mem.type = 'corporate' AND staff.id =:staff_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':staff_id' => $_SESSION['staff_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>CORPORATE SALE'S BY : " . $rows['fullname'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
				</tr>
				<tr style='background-color: beige;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, staff.fullname
					FROM members as mem
					LEFT JOIN sales_staff as staff on mem.staff_referral = staff.fullname
					WHERE staff.id =:staff_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':staff_id' => $_SESSION['staff_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>TOTAL SALE'S BY : " . $rows['fullname'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
				</tr>
			</table>
		</fieldset>

	</div>
	<!--END STAFF-->
	<!--START TEAM-->
	<div class="large-6 columns">
		<fieldset style=" color: blue;">
			<legend>TEAM PERFORMANCE FOR PAST MONTH:</legend>
			<hr>
			<table style='width:100%;'>

				<tr style='background-color: aquamarine;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, agent.name
					FROM members as mem
					LEFT JOIN locations as agent on mem.team_name = agent.name
					WHERE mem.type = 'cash' AND agent.id =:agent_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':agent_id' => $_SESSION['agent_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>CASH SALE'S BY TEAM : " . $rows['name'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
					</td>
				</tr>
				<tr style='background-color: aquamarine;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, agent.name
					FROM members as mem
					LEFT JOIN locations as agent on mem.team_name = agent.name
					WHERE mem.type = 'installment' AND agent.id =:agent_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':agent_id' => $_SESSION['agent_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>INSTALLMENT SALE'S BY TEAM : " . $rows['name'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
				</tr>
				<tr style='background-color: aquamarine;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, agent.name
					FROM members as mem
					LEFT JOIN locations as agent on mem.team_name = agent.name
					WHERE mem.type = 'corporate' AND agent.id =:agent_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':agent_id' => $_SESSION['agent_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>CORPORATE SALE'S BY TEAM : " . $rows['name'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
				</tr>
				<tr style='background-color: aquamarine;'>
					<?php
					$sql = "SELECT count(mem.id) as memCount, sum(sale_price - max_discount) as memSum, agent.name
					FROM members as mem
					LEFT JOIN locations as agent on mem.team_name = agent.name
					WHERE agent.id =:agent_id AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())					
					ORDER BY mem.booked_date";
					$q = $db->prepare($sql);
					$q->execute(array(':agent_id' => $_SESSION['agent_id']));
					$rows = $q->fetchAll(PDO::FETCH_ASSOC);
					foreach ($rows as $rows) {
						echo "<td>TOTAL SALE'S BY TEAM : " . $rows['name'] . "</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memCount'], 0) . " BIKES</td>";
						echo "<td style='text-align: right;'>" . number_format($rows['memSum'], 2) . "</td>";
					}
					?>
				</tr>
			</table>
		</fieldset>
	</div>
	<!--END TEAM-->
	<hr>
	<div class="large-12 columns">
		<fieldset style=" color: blue;">
			<legend>BOOKINGS FOR PAST WEEK BY YOUR TEAM TO BE EXPIRED:</legend>
			<hr>
			<table id="table_expire" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>#</th>
						<th>Booked Date:</th>
						<th>Model/Product:</th>
						<th>Customer:</th>
						<th>Booked By:</th>
						<th>Status</th>
						<th style="text-align: right;">Price/Advance:</th>
						<th style="text-align: right;">Paid Amount:</th>
						<th style="text-align: right;">Balance Amount:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$memberQuery = "SELECT mem.*, modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, loc.id as location_id, loc.name as showroom, pro.id as product_id, pro.name as model, pro.engine_no, pro.frame_no, pro.color, staff.id as staff_id, staff.fullname as staff, mem.type, mem.booking_expire_date, cop.financer_name
                	FROM members as mem
                	LEFT JOIN models as modl on mem.model_id = modl.model_id
                	LEFT JOIN member_products as mempro on mem.id = mempro.member_id
                	LEFT JOIN products as pro on mempro.product_id = pro.id
                	JOIN locations as loc on mem.agent_id = loc.id
                	JOIN sales_staff as staff on mem.registered_by = staff.id
                	LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
                	WHERE mem.type = 'corporate' AND mem.status IN ('booked', 'pending') AND mem.agent_id=:agent_id AND 
					WEEK(mem.booking_expire_date) = WEEK(NOW()) AND MONTH(mem.booking_expire_date) = MONTH(NOW()) AND YEAR(mem.booking_expire_date) = YEAR(NOW())	
					ORDER BY mem.booking_expire_date";

					$memberSql = $db->prepare($memberQuery);
					$memberSql->execute(array(':agent_id' => $_SESSION['agent_id']));
					$memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

					foreach ($memberRows as $memberRows) {
						$paid = 0;
						echo "<tr>";

						$price = (float) $memberRows['sale_price'] - (float) $memberRows['max_discount'];
						$balance = $price - $paid;

						echo "<td>
                        <p class='radius label' style='color:white; background-color: purple; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                        <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                        </td>";

						echo "<td>
                        <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</p>
                        <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: purple;'>CORPORATE</p>
                        </td>";

						if (empty($memberRows['member_product_id'])) {
							echo "<td style='color: red;'>{$memberRows['model_name']} 
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
						} else {
							echo "<td style='color: blue;'>{$memberRows['model']}
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
						}

						echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                        <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

						echo "<td>{$memberRows['staff']}";
						if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
							echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
						}
						echo "</td>";

						echo "<td><span class='radius success label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
						echo "<td style='text-align: right;'>" . number_format($price, 2) . "</td>";
						echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";

						if ($balance > 0) {
							echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . "</td>";
						} else {
							echo "<td style='text-align: right;'>" . number_format($balance, 2) . "</td>";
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
			<legend>BOOKINGS FOR PAST WEEK BY YOUR TEAM:</legend>
			<hr>
			<table id="bookings_table" class="display nowrap" style="width:100%;">
				<thead>
					<tr>
						<th>#</th>
						<th>Booked Date:</th>
						<th>Model/Product:</th>
						<th>Customer:</th>
						<th>Booked By:</th>
						<th>Status</th>
						<th style="text-align: right;">Price/Advance:</th>
						<th style="text-align: right;">Paid Amount:</th>
						<th style="text-align: right;">Balance Amount:</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$memberQuery = "SELECT mem.*, modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, loc.id as location_id, loc.name as showroom, pro.id as product_id, pro.name as model, pro.engine_no, pro.frame_no, pro.color, staff.id as staff_id, staff.fullname as staff, mem.type, mem.booking_expire_date, cop.financer_name
                	FROM members as mem
                	LEFT JOIN models as modl on mem.model_id = modl.model_id
                	LEFT JOIN member_products as mempro on mem.id = mempro.member_id
                	LEFT JOIN products as pro on mempro.product_id = pro.id
                	JOIN locations as loc on mem.agent_id = loc.id
                	JOIN sales_staff as staff on mem.registered_by = staff.id
                	LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
                	WHERE mem.status IN ('booked', 'pending', 'agreement_signed', 'approved') AND
					mem.agent_id=:agent_id AND WEEK(mem.booked_date) = WEEK(NOW()) AND MONTH(mem.booked_date) = MONTH(NOW()) AND YEAR(mem.booked_date) = YEAR(NOW())	
                	ORDER BY mem.booked_date";

					$memberSql = $db->prepare($memberQuery);
					$memberSql->execute(array(':agent_id' => $_SESSION['agent_id']));
					$memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

					foreach ($memberRows as $memberRows) {
						$paid = 0;
						echo "<tr>";
						if ($memberRows['type'] == 'corporate') {
							$price = (float) $memberRows['sale_price'] - (float) $memberRows['max_discount'];
							$balance = $price - $paid;

							echo "<td>
                        	<p class='radius label' style='color:white; background-color: purple; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                        	</td>";

							echo "<td>
                        	<p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</p>
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: purple;'>CORPORATE</p>
                        	</td>";

							if (empty($memberRows['member_product_id'])) {
								echo "<td style='color: red;'>{$memberRows['model_name']} 
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
							} else {
								echo "<td style='color: blue;'>{$memberRows['model']}
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
							}

							echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

							echo "<td>{$memberRows['staff']}";
							if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
								echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
							}
							echo "</td>";

							echo "<td><span class='radius success label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
							echo "<td style='text-align: right;'>" . number_format($price, 2) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";

							if ($balance > 0) {
								echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . "</td>";
							} else {
								echo "<td style='text-align: right;'>" . number_format($balance, 2) . "</td>";
							}
						} else if ($memberRows['type'] == 'cash') {

							$price = (float) $memberRows['sale_price'] - (float) $memberRows['max_discount'];

							$payQuery = "SELECT sum(amount) as paidAmount
                        	FROM payments
                        	WHERE user=:member_id and (type = 'first' || type = 'cash' || type = 'bookingfee')
                        	LIMIT 1";

							$paySql = $db->prepare($payQuery);
							$paySql->execute(array(':member_id' => $memberRows['id']));
							$payRows = $paySql->fetch(PDO::FETCH_ASSOC);
							$paid = (float) $payRows['paidAmount'];
							$balance = $price - $paid;

							echo "<td>
                        	<p class='radius label' style='color:white; background-color: green; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                        	</td>";

							echo "<td>
                        	<p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</p>
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>CASH</p>
                        	</td>";

							if (empty($memberRows['member_product_id'])) {
								echo "<td style='color: red;'>{$memberRows['model_name']} 
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
							} else {
								echo "<td style='color: blue;'>{$memberRows['model']}
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
							}

							echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

							echo "<td>{$memberRows['staff']}";
							if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
								echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
							}
							echo "</td>";

							echo "<td><span class='radius success label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
							echo "<td style='text-align: right;'>" . number_format($price, 2) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";

							if ($balance > 0) {
								echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . "</td>";
							} else {
								echo "<td style='text-align: right;'>" . number_format($balance, 2) . "</td>";
							}
						} else {

							$price = (float) $memberRows['min_advance'];

							$payQuery = "SELECT sum(amount) as paidAmount
                        	FROM payments
                        	WHERE user=:member_id and (type = 'first' || type = 'bookingfee' || type = 'additionaladvance')
                        	LIMIT 1";

							$paySql = $db->prepare($payQuery);
							$paySql->execute(array(':member_id' => $memberRows['id']));
							$payRows = $paySql->fetch(PDO::FETCH_ASSOC);
							$paid = (float) $payRows['paidAmount'];

							$balance = ($price - $paid) > 0 ? ($price - $paid) : 0;

							echo "<td>
                        	<p class='radius label' style='color:white; background-color: blue; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                        	</td>";

							echo "<td>
                        	<p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</p>
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: blue;'>INSTALLMENT</p>
                        	</td>";

							if (empty($memberRows['member_product_id'])) {
								echo "<td style='color: red;'>{$memberRows['model_name']} 
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
							} else {
								echo "<td style='color: blue;'>{$memberRows['model']}
                            <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
							}

							echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']}
                        	<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

							echo "<td>{$memberRows['staff']}";
							if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
								echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
							}
							echo "</td>";

							echo "<td><span class='radius success label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
							echo "<td style='text-align: right;'>" . number_format($price, 2) . "</td>";
							echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";

							if ($balance > 0) {
								echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . "</td>";
							} else {
								echo "<td style='text-align: right;'>" . number_format($balance, 2) . "</td>";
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
			<legend>COLLECTIONS FOR PAST WEEK BY YOUR TEAM:</legend>
			<hr>
			<table class='display' style='width:100%;' id='collection_table'>
				<thead>
					<tr>
						<td>Date</td>
						<td>Location</td>
						<td>Type</td>
						<td>Mode</td>
						<td>Product</td>
						<td>Customer</td>
						<td>Taken by</td>
						<td>Price</td>
					</tr>
				</thead>

				<?php
				$payQuery = "SELECT pay.payment_date, pay.type, pay.method, pay.amount, pay.referenceNumber, pay.payment_of, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, pro.id as product_id, pro.name as modelName, pro.engine_no, loc.name as locationName, staff.fullname as staffName
				FROM payments as pay
				LEFT JOIN locations as loc on pay.agent_id = loc.id
				LEFT JOIN members as mem on pay.user = mem.id
				LEFT JOIN member_products as mempro on mem.id = mempro.member_id
				LEFT JOIN products as pro on mempro.product_id = pro.id
				LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
				WHERE pay.agent_id=:agent_id AND WEEK(payment_date) = WEEK(NOW()) AND MONTH(payment_date) = MONTH(NOW()) AND YEAR(payment_date) = YEAR(NOW())					
				ORDER by pay.payment_date DESC";


				$paySql = $db->prepare($payQuery);
				$paySql->execute(array(':agent_id' => $_SESSION['agent_id']));
				$payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);

				foreach ($payRows as $payRows) {
					echo "<tr>";
					echo "<td>" . date('Y-m-d H:i:s', strtotime($payRows['payment_date'])) . "</td>";
					echo "<td>" . $payRows['locationName'] . "</td>";
					echo "<td style='text-transform: capitalize;'>" . $payRows['type'] . "</td>";
					echo "<td style='text-transform: capitalize;'>" . $payRows['method'] . "</td>";
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewProduct&id=" . $payRows['product_id'] . "'>{$payRows['modelName']} - {$payRows['engine_no']}</td>";
					echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $payRows['member_id'] . "'>{$payRows['fullname']} - {$payRows['id_no']}</td>";
					echo "<td>" . $payRows['staffName'] . "</td>";
					echo "<td style='text-align:right;'>" . number_format($payRows['amount'], 2) . "</td>";
					echo "</tr>";
				}
				?>
			</table>
			<br>
			<?php
			$payQuery = "SELECT SUM(pay.amount) as total
			FROM payments as pay
			LEFT JOIN locations as loc on pay.agent_id = loc.id
			LEFT JOIN members as mem on pay.user = mem.id
			LEFT JOIN member_products as mempro on mem.id = mempro.member_id
			LEFT JOIN products as pro on mempro.product_id = pro.id
			LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
			WHERE pay.agent_id=:agent_id AND WEEK(payment_date) = WEEK(NOW()) AND MONTH(payment_date) = MONTH(NOW()) AND YEAR(payment_date) = YEAR(NOW())					
			ORDER by pay.payment_date DESC";

			$paySql = $db->prepare($payQuery);
			$paySql->execute(array(':agent_id' => $_SESSION['agent_id']));
			$sumrows = $paySql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($sumrows as $sumrows) {
				echo "<table style='width:100%;'>						
				<tr style='background-color: darkgray;'>						
				<td>COLLECTION TOTAL</td>						
				<td>:</td>						
				<td style='text-align: right;'>" . number_format($sumrows['total'], 2) . "</td>						
				</tr>								
				</table>";
			}
			?>
		</fieldset>
	</div>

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
				responsive: true,
				lengthChange: false,
				info: false,
				searching: false,
				scrollX: false,
				order: [
					[1, 'desc']
				],
			});

			$('#bookings_table').DataTable({
				responsive: true,
				lengthChange: false,
				info: false,
				searching: false,
				scrollX: false,
				order: [
					[1, 'desc']
				],
			});

			$('#collection_table').DataTable({
				responsive: true,
				lengthChange: false,
				info: false,
				searching: false,
				scrollX: false,
				order: [
					[0, 'desc']
				],
			});
		});
	</script>

</div>