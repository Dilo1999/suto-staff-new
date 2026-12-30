<?php
if (!defined('direct')) {
  die('Sorry no direct access');
} ?>
<div class="large-12 columns">
    <h4>MANAGE BOOKINGS</h4>

    <table id="example" class="display nowrap" style="width:100%;">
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
                <th style="text-align: right;">Actions:</th>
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
        WHERE mem.released = 'no'
        ORDER BY mem.booked_date DESC
        LIMIT 100";

            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute();
            $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($memberRows as $memberRows) {
              $paid = 0;
              echo '<tr>';

              if ($memberRows['type'] == 'normal' && $memberRows['sale_type'] == 'fullcash') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: green; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'normal' && $memberRows['sale_type'] == 'installment') {
                $price = (float) $memberRows['min_advance'];
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'bookingfee', 'additionaladvance') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];

                $balance = $price - $paid > 0 ? $price - $paid : 0;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: blue; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: blue;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: blue;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if ($memberRows['status'] == 'approved' && !empty($memberRows['member_product_id'])) {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'sign-agreement/' . $memberRows['id'] . "'>Sign</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'corporate' && $memberRows['sale_type'] == 'none') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: purple; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: purple;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']} ({$memberRows['financer_name']})
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: purple;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'corporate' && $memberRows['sale_type'] == 'fullcash') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: purple; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: purple;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']} ({$memberRows['financer_name']})
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: purple;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'corporate' && $memberRows['sale_type'] == 'installment') {
                $price = (float) $memberRows['min_advance'];
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'bookingfee', 'additionaladvance') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];

                $balance = $price - $paid > 0 ? $price - $paid : 0;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: purple; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: purple;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: purple;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: purple;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']} ({$memberRows['financer_name']})
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: purple;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if ($memberRows['status'] == 'approved' && !empty($memberRows['member_product_id'])) {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'sign-agreement/' . $memberRows['id'] . "'>Sign</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'exchange' && $memberRows['sale_type'] == 'none') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: deeppink; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: deeppink;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: deeppink;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'exchange' && $memberRows['sale_type'] == 'fullcash') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: deeppink; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: deeppink;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: deeppink;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'exchange' && $memberRows['sale_type'] == 'installment') {
                $price = (float) $memberRows['min_advance'];
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'bookingfee', 'additionaladvance') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];

                $balance = $price - $paid > 0 ? $price - $paid : 0;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: deeppink; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: deeppink;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: deeppink;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: deeppink;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: purple;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($paid > 0) {
                  echo " <a class='radius label' style='color:white; background-color: green;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if ($memberRows['status'] == 'approved' && !empty($memberRows['member_product_id'])) {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'sign-agreement/' . $memberRows['id'] . "'>Sign</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'promotion') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: navy; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: navy;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($memberRows['status'] == 'booked') {
                  echo " <a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'giveaway') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: navy; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: navy;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($memberRows['status'] == 'booked') {
                  echo " <a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'sponsorship') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: navy; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: navy;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($memberRows['status'] == 'booked') {
                  echo " <a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'donation') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: navy; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: navy;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($memberRows['status'] == 'booked') {
                  echo " <a class='radius label' style='color:white; background-color: navy;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } elseif ($memberRows['type'] == 'tr' && $memberRows['sale_type'] == 'staff') {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: tomato; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: tomato;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($memberRows['status'] == 'booked') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              } else {
                $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['special_discount']);
                $payQuery = "SELECT sum(amount) as paidAmount FROM payments WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee') LIMIT 1";

                $paySql = $db->prepare($payQuery);
                $paySql->execute([':member_id' => $memberRows['id']]);
                $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                $paid = (float) $payRows['paidAmount'];
                $balance = $price - $paid;

                echo "<td>
                    <p class='radius label' style='color:white; background-color: tomato; margin-bottom:0px;'>CUS-" .
                  sprintf('%06d', $memberRows['id']) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                echo "<td>
                    <p style='margin-bottom:0px;'>" .
                  date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) .
                  "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: tomato;'>{$memberRows['type']} - {$memberRows['sale_type']}</p>
                    </td>";

                if (empty($memberRows['member_product_id'])) {
                  echo "<td style='color: red;'>{$memberRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                  echo "<td style='color: blue;'>{$memberRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$memberRows['engine_no']} - {$memberRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" .
                  $siteurl .
                  'api.php?type=viewCustomer&id=' .
                  $memberRows['id'] .
                  "'>{$memberRows['fullname']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']} {$memberRows['financer_name']}</p></td>";

                echo "<td>{$memberRows['staff']}";
                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                  echo "<p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>";
                }
                echo '</td>';

                $statusClass = ($memberRows['status'] == 'awaiting_refund') ? 'alert' : 'success';
                echo "<td><span class='radius {$statusClass} label' style='text-transform: uppercase;'>{$memberRows['status']}</span></td>";
                echo "<td style='text-align: right;'>" . number_format($price, 2) . '</td>';
                echo "<td style='text-align: right;'>" . number_format($paid, 2) . '</td>';

                if ($balance > 0) {
                  echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . '</td>';
                } else {
                  echo "<td style='text-align: right;'>" . number_format($balance, 2) . '</td>';
                }

                echo "<td style='text-align: right;'>";
                if ($memberRows['status'] == 'pending') {
                  echo "<a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'pay_booking/' . $memberRows['id'] . "'>Pay</a> ";
                }
                if ($memberRows['status'] == 'booked') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'>Approve</a>";
                }
                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                  echo " <a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a>";
                }
                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                  echo " <a class='radius label' style='color:white; background-color: tomato;' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'>Request Refund</a>";
                }
                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'>Refund</a>";
                }
                if (preg_match('/root/', $_SESSION['user_level'])) {
                  echo " <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . 'remove-bookings/' . $memberRows['id'] . "'>Remove</a>";
                }
                echo '</td>';
              }
              echo '</tr>';
            }
            ?>
        </tbody>
    </table>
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


<script type="text/javascript">
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }

    $(document).ready(function() {
        $('#example').DataTable({
            lengthChange: true,
            responsive: true,
            searching: true,
            scrollX: false,
            lengthMenu: [
                [50, 100, 250, 500, -1],
                [50, 100, 250, 500, 'All'],
            ],
            order: [
                [1, 'desc']
            ],
        });
    });

    $("a.payments").colorbox({
        onComplete: function() {

        }
    });
</script>
