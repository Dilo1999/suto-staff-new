<?php

session_start();
ob_start();
error_reporting(E_ALL);

if (isset($_GET['id'])) {
  $id = strip_tags($_GET['id']);
  $type = strip_tags($_GET['type']);
  $filter1 = '';

  if (isset($_GET['filter1'])) {
    $filter1 = strip_tags($_GET['filter1']);
  }

  define('direct', 'true');

  if (!isset($_SESSION['staff_id'])) {
    header('location: login.php');
    exit();
  }
  include_once 'config.php';

  if ($type == 'bookingprices') {
    $memberQuery = "SELECT mem.*, loc.id, loc.name as showroom, pro.name as model, pro.engine_no, pro.color, proloc.name as productLocation, staff.fullname as staff, mem.type, cop.financer_name
		FROM members as mem
		JOIN locations as loc on mem.agent_id = loc.id
		JOIN products as pro on mem.product = pro.id
		JOIN locations as proloc on pro.agent_id = proloc.id
		JOIN sales_staff as staff on mem.registered_by = staff.id
		LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
		WHERE mem.id=:member_id";

    $memberSql = $db->prepare($memberQuery);
    $memberSql->execute([':member_id' => $id]);
    $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($memberRows as $memberRows) {
      if ($memberRows['type'] == 'cash') {
        echo "<table class='large-12 columns' style='text-align: right; white-space: nowrap;'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Sale Price:</td>';
        echo '<td>Max Discount:</td>';
        echo '<td>Booking Fee:</td>';
        echo '<td>Price:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . number_format($memberRows['sale_price'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['max_discount'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['booking_fee'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['sale_price'] - $memberRows['max_discount'] - $memberRows['booking_fee'], 2) . '</td>';
        echo '</tr>';
        echo '</table>';
      } else {
        $sale_price = (float) $memberRows['sale_price'];
        $max_discount = (float) $memberRows['max_discount'];
        $min_advance = (float) $memberRows['min_advance'];
        $booking_fee = (float) $memberRows['booking_fee'];
        $installment_duration = (int) $memberRows['installment_duration'];
        $subTotal = $sale_price - $max_discount - ($min_advance + $booking_fee);

        $installmentCharge = 0;
        if ($memberRows['financial_charge'] == 'yes') {
          $installmentCharge = $subTotal * 0.025;
        }

        $totalInstallmentCharge = $installmentCharge * $installment_duration;
        $finalPrice = $totalInstallmentCharge + $subTotal;
        echo '<h5>BOOKING FEE</h5>';
        echo "<table class='large-12 columns' style='text-align: right; white-space: nowrap;'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Min Advance:</td>';
        echo '<td>Booking Fee:</td>';
        echo '<td>Balance Adavance:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . number_format($memberRows['booking_fee'] + $memberRows['min_advance'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['booking_fee'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['min_advance'], 2) . '</td>';
        echo '</tr>';
        echo '</table>';

        echo '<h5>INSTALLMENT SCHEMA</h5>';
        echo "<table class='large-12 columns' style='text-align: right; white-space: nowrap;'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Duration:</td>';
        echo '<td>Sale Price:</td>';
        echo '<td>Max Discount:</td>';
        echo '<td>Min Advance:</td>';
        echo '<td>Booking Fee:</td>';
        echo '<td>Deal Price:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . number_format($memberRows['installment_duration'], 0) . '</td>';
        echo '<td>' . number_format($memberRows['sale_price'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['max_discount'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['min_advance'], 2) . '</td>';
        echo '<td>' . number_format($memberRows['booking_fee'], 2) . '</td>';
        echo '<td>' . number_format($finalPrice, 2) . '</td>';
        echo '</tr>';
        echo '</table>';
      }
    }
  }

  if ($type == 'viewModel') {
    $modelQuery = 'SELECT * FROM models WHERE model_id=:model_id';
    $modelSql = $db->prepare($modelQuery);
    $modelSql->execute([':model_id' => $id]);
    $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($modelRows as $modelRows) {
      echo "<table class='large-12 columns' style='text-align: right; white-space: nowrap;'>";
      echo '<thead>';
      echo '<tr>';
      echo '<td>Name:</td>';
      echo '<td>Price:</td>';
      echo '<td>Max Discount:</td>';
      echo '<td>Min Adavance:</td>';
      echo '</tr>';
      echo '</thead>';
      echo '<tr>';
      echo '<td>' . $modelRows['model_name'] . '</td>';
      echo '<td>' . number_format($modelRows['sale_price'], 2) . '</td>';
      echo '<td>' . number_format($modelRows['max_discount'], 2) . '</td>';
      echo '<td>' . number_format($modelRows['min_advance'], 2) . '</td>';
      echo '</tr>';
      echo '</table>';
    }
  }
  if ($type == 'viewModelProduct') {
    echo '<h6>MODEL DETAILS</h6>';
    $modelQuery = "SELECT modl.model_id, modl.model_name, modl.built_year, modl.color, modlp.sale_price, modlp.min_advance, modlp.max_discount
        FROM models as modl
        LEFt JOIN model_prices as modlp on modl.model_id = modlp.model_id AND modlp.status = 1
        WHERE modl.model_id=:model_id";

    $modelSql = $db->prepare($modelQuery);
    $modelSql->execute([':model_id' => $id]);
    $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);

    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    echo '<thead>';
    echo '<tr>';
    echo '<td>Model:</td>';
    echo '<td>Color:</td>';
    echo "<td style='text-align: right;'>Sale Price:</td>";
    echo "<td style='text-align: right;'>Max. Discount:</td>";
    echo "<td style='text-align: right;'>Min. Advance:</td>";
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($modelRows as $modelRows) {
      echo '<tr>';
      echo '<td>' . $modelRows['model_name'] . '</td>';
      echo '<td>' . $modelRows['color'] . '</td>';
      echo "<td style='font-weight: bold; text-align: right;'>" . $modelRows['sale_price'] . '</td>';
      echo "<td style='font-weight: bold; text-align: right;'>" . $modelRows['max_discount'] . '</td>';
      echo "<td style='font-weight: bold; text-align: right;'>" . $modelRows['min_advance'] . '</td>';
      echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
    echo '<br>';

    if ($filter1 == 'new') {
      echo '<h6>PROMOTION DETAILS</h6>';
      $promoQuery = "SELECT promo.*
            FROM promotions as promo
            JOIN promotion_products as promop on promo.promotion_id = promop.promotion_id
            WHERE promo.status='active' AND promop.model_id=:model_id";

      $promoSql = $db->prepare($promoQuery);
      $promoSql->execute([':model_id' => $id]);
      $promoRows = $promoSql->fetchAll(PDO::FETCH_ASSOC);

      echo "<table class='large-12 columns' style='white-space: nowrap;'>";
      echo '<thead>';
      echo '<tr>';
      echo '<td>Prmotion Name:</td>';
      echo '<td>Promotion Code #:</td>';
      echo '<td>Type:</td>';
      echo "<td style='text-align: right;'>Max. Discount:</td>";
      echo "<td style='text-align: right;'>Min. Advance:</td>";
      echo '</tr>';
      echo '</thead>';
      echo '<tbody>';

      foreach ($promoRows as $promoRows) {
        echo '<tr>';
        echo "<td style='color: blue; font-weight: bold; text-transform: uppercase;'>" . $promoRows['name'] . '</td>';
        echo "<td style='font-weight: bold;'>" . $promoRows['promo_code'] . '</td>';
        echo "<td style='text-transform: uppercase;'>" . $promoRows['type'] . '</td>';
        echo "<td style='font-weight: bold; text-align: right;'>" . $promoRows['advance'] . '</td>';
        echo "<td style='font-weight: bold; text-align: right;'>" . $promoRows['discount'] . '</td>';
        echo '</tr>';
      }
      echo '</tbody>';
      echo '</table>';
      echo '<br>';
    }

    echo '<h6>PRODUCT DETAILS</h6>';
    $productQuery = "SELECT loc.name as locationName, pro.*
        FROM products as pro
		JOIN locations as loc on pro.agent_id = loc.id
        WHERE pro.status IN ('container', 'arrived', 'available') AND pro.booked=:booked AND pro.model_id=:model_id AND pro.conditions=:conditions";

    $productSql = $db->prepare($productQuery);
    $productSql->execute([':booked' => 'no', ':model_id' => $id, ':conditions' => $filter1]);
    $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    echo '<thead>';
    echo '<tr>';
    echo '<td>Location:</td>';
    echo '<td>Engine #:</td>';
    echo '<td>Frame #:</td>';
    echo '<td>Color:</td>';
    echo '<td>Reg #:</td>';
    echo '<td>Status:</td>';
    echo '<td>Type:</td>';
    echo '<td>Condition:</td>';
    echo "<td style='text-align: right;'>Sale Price:</td>";
    echo "<td style='text-align: right;'>Max. Discount:</td>";
    echo "<td style='text-align: right;'>Min. Advance:</td>";
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($productRows as $productRows) {
      echo '<tr>';
      echo "<td style='color: blue; font-weight: bold; text-transform: uppercase;'>" . $productRows['locationName'] . '</td>';
      echo "<td style='font-weight: bold;'>" . $productRows['engine_no'] . '</td>';
      echo "<td style='font-weight: bold;'>" . $productRows['frame_no'] . '</td>';
      echo '<td>' . $productRows['color'] . '</td>';

      if ($productRows['registration_number']) {
        echo "<td><span class='radius label' style='color:white; background-color: black;'>{$productRows['registration_number']}</span></td>";
      } else {
        echo '<td></td>';
      }

      if ($productRows['color'] == 'container') {
        echo "<td><span class='radius label' style='color:white; background-color: blue;'>CONTAINER</span></td>";
      } elseif ($productRows['color'] == 'arrived') {
        echo "<td><span class='radius label' style='color:white; background-color: orange;'>ARRIVED</span></td>";
      } else {
        echo "<td><span class='radius label' style='color:white; background-color: green;'>AVAILABLE</span></td>";
      }

      if ($productRows['sale_type'] == 'fullcash') {
        echo "<td><span class='radius label' style='color:white; background-color: blue;'>{$productRows['sale_type']}</span></td>";
      } else {
        echo "<td><span class='radius label' style='color:white; background-color: orange;'>{$productRows['sale_type']}</span></td>";
      }

      if ($productRows['conditions'] == 'new') {
        echo "<td><span class='radius label' style='color:white; background-color: green;'>{$productRows['conditions']}</span></td>";
      } elseif ($productRows['conditions'] == 'used') {
        echo "<td><span class='radius label' style='color:white; background-color: orange;'>{$productRows['conditions']}</span></td>";
      } elseif ($productRows['conditions'] == 'damaged') {
        echo "<td><span class='radius label' style='color:white; background-color: red;'>{$productRows['conditions']}</span></td>";
      } else {
        echo "<td><span class='radius label' style='color:white; background-color: black;'>{$productRows['conditions']}</span></td>";
      }

      echo "<td style='font-weight: bold; text-align: right;'>" . $productRows['sale_price'] . '</td>';
      echo "<td style='font-weight: bold; text-align: right;'>" . $productRows['max_discount'] . '</td>';
      echo "<td style='font-weight: bold; text-align: right;'>" . $productRows['min_advance'] . '</td>';
      echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';
  }

  if ($type == 'viewProduct') {
    $productQuery = "SELECT pro.*, loc.name as locationName
		FROM products as pro
		JOIN locations as loc on pro.agent_id = loc.id
		WHERE pro.id=:product_id";

    $productSql = $db->prepare($productQuery);
    $productSql->execute([':product_id' => $id]);
    $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($productRows as $productRows) {
      echo "<table class='large-12 columns' style='text-align: right; white-space: nowrap;'>";
      echo '<thead>';
      echo '<tr>';
      echo '<td>Location:</td>';
      echo '<td>Model:</td>';
      echo '<td>Engine #:</td>';
      echo '<td>Frame #:</td>';
      echo '<td>Color:</td>';
      echo '<td>Condition:</td>';
      echo '<td>Reg #:</td>';
      echo '<td>Price:</td>';
      echo '<td>Max Discount:</td>';
      echo '<td>Min Adavance:</td>';
      echo '</tr>';
      echo '</thead>';
      echo '<tr>';
      echo '<td>' . $productRows['locationName'] . '</td>';
      echo '<td>' . $productRows['name'] . '</td>';
      echo '<td>' . $productRows['engine_no'] . '</td>';
      echo '<td>' . $productRows['frame_no'] . '</td>';
      echo '<td>' . $productRows['color'] . '</td>';
      echo "<td style='font-weight: bold; color: blue; text-transform: uppercase;'>" . $productRows['conditions'] . '</td>';

      echo '<td>' . $productRows['registration_number'] . '</td>';
      echo '<td>' . number_format($productRows['sale_price']) . '</td>';
      echo '<td>' . number_format($productRows['max_discount']) . '</td>';
      echo '<td>' . number_format($productRows['min_advance']) . '</td>';
      echo '</tr>';
      echo '</table>';
    }
  }
  if ($type == 'viewCustomer') {
    $memberQuery = "SELECT mem.*, cop.financer_name
		FROM members as mem
		LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
		WHERE mem.id=:member_id LIMIT 1";

    $memberSql = $db->prepare($memberQuery);
    $memberSql->execute([':member_id' => $_GET['id']]);
    $memberCount = $memberSql->rowCount();

    if ($memberCount == 1) {
      $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($memberRows as $memberRows) {
        echo "<h5 style='text-transform: uppercase; color:blue;'>{$memberRows['fullname']} - {$memberRows['type']}</h5>";
        echo '<hr>';

        echo "<div class='large-12 columns'>
					<h5>CUSTOMER INFO</h5>

					<div class='large-12 columns'>
						<label>ID Card # : " .
          $memberRows['id_no'] .
          " </label>
					</div>

					<div class='large-12 columns'>
						<label>Full Name : " .
          $memberRows['fullname'] .
          "</label>
					</div>

					<div class='large-12 columns'>
						<label>Contact # : " .
          $memberRows['contact_no'] .
          "</label>
					</div>

					<div class='large-12 columns'>
						<label>Address: " .
          $memberRows['address'] .
          "</label>
					</div>
				</div>";
        echo '<hr>';

        echo "<div class='large-12 columns'>
					<h5>ALTERNATIVE CUSTOMER INFO</h5>

					<div class='large-12 columns'>
						<label>ID Card # : " .
          $memberRows['alternative_id'] .
          "</label>
					</div>
					<div class='large-12 columns'>
						<label>Name : " .
          $memberRows['alternative_id'] .
          "</label>
					</div>
					<div class='large-12 columns'>
						<label>Contact # : " .
          $memberRows['alternative_id'] .
          "</label>
					</div>
					<div class='large-12 columns'>
						<label>Relationship : " .
          $memberRows['alternative_relationship'] .
          "</label>
					</div>
				</div>";
        echo '<hr>';

        if ($memberRows['type'] == 'installment') {
          echo "<div class='large-12 columns'>

					<h5>GURANTOR INFO</h5>

					<div class='large-12 columns'>
						<label>ID Card # : " .
            $memberRows['guarantor_id'] .
            "</label>
					</div>

					<div class='large-12 columns'>
						<label>Name : " .
            $memberRows['guarantor_name'] .
            "</label>
					</div>

					<div class='large-12 columns'>
						<label>Contact # : " .
            $memberRows['guarantor_contact'] .
            "</label>
					</div>

					<div class='large-12 columns'>
						<label>Address : " .
            $memberRows['guarantor_address'] .
            "</label>
					</div>
					</div>";
          echo '<hr>';
        }

        if ($memberRows['financer_id'] != null) {
          echo "<div class='large-12 columns'>

						<h5>FINANCER INFO <span class='radius success label'>" .
            $memberRows['financer_name'] .
            "</span></h5>

						<div class='large-12 columns'>
							<label>Booking Expire Date : " .
            $memberRows['booking_expire_date'] .
            "</label>
						</div>
					</div>";

          echo '<hr>';
        }
      }
    }
  }
  if ($type == 'viewProductCustomer') {
    $regQuery = "SELECT reg.remarks as regRemark, pro.id as product_id, pro.engine_no, pro.frame_no, pro.name as model, pro.color, mem.*, loc.name as locationName
		FROM registrations as reg
		JOIN products as pro on reg.product_id = pro.id
		JOIN locations as loc on pro.agent_id = loc.id
		JOIN members as mem on pro.id = mem.product
		WHERE pro.id=:product_id
		ORDER BY reg.created_date DESC
		LIMIT 1";

    $regSql = $db->prepare($regQuery);
    $regSql->execute([':product_id' => $id]);
    $regCount = $regSql->rowCount();

    if ($regCount > 0) {
      $regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($regRows as $regRows) {
        echo "<h5 style='text-transform: uppercase; color:blue;'>{$regRows['fullname']} - {$regRows['type']}</h5>";
        echo '<hr>';

        echo "<div class='large-6 columns'>

				<h5>CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $regRows['id_no'] .
          " </label>
				</div>

				<div class='large-12 columns'>
				<label>Full Name : " .
          $regRows['fullname'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $regRows['contact_no'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Address: " .
          $regRows['address'] .
          "</label>
				</div>
				</div>";

        echo "<div class='large-6 columns'>

				<h5>ALTERNATIVE CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $regRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Name : " .
          $regRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $regRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Relationship : " .
          $regRows['alternative_relationship'] .
          "</label>
				</div>
				</div>";
        echo '<hr>';

        if ($regRows['type'] == 'installment') {
          echo "<div class='large-6 columns'>

					<h5>GURANTOR INFO</h5>";

          echo "<div class='large-12 columns'>
					<label>ID Card # : " .
            $regRows['guarantor_id'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Name : " .
            $regRows['guarantor_name'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Contact # : " .
            $regRows['guarantor_contact'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Address : " .
            $regRows['guarantor_address'] .
            "</label>
					</div>
					</div>";
        }

        echo "<div class='large-6 columns'>
					<div class='large-12 columns'>
					<label style='color:red;'>Remarks : " .
          $regRows['regRemark'] .
          "</label>
					</div>
					</div>";
        echo '<hr>';

        if ($regRows['financer_id'] != null) {
          echo "<h5>FINANCER INFO <span class='radius success label'>" . $regRows['financer_name'] . '</span></h5>';
          echo "<div class='large-12 columns'>
					<label>Booking Expire Date : " .
            $regRows['booking_expire_date'] .
            "</label>
					</div>";
          echo '<hr>';
        }

        echo "<table class='large-12 columns' style='white-space: nowrap;'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Location:</td>';
        echo '<td>Model:</td>';
        echo '<td>Engine #:</td>';
        echo '<td>Frame #:</td>';
        echo '<td>Color:</td>';
        echo '<td>Reg #:</td>';
        echo '<td>Price:</td>';
        echo '<td>Max Discount:</td>';
        echo '<td>Min Adavance:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . $regRows['locationName'] . '</td>';
        echo '<td>' . $regRows['model'] . '</td>';
        echo '<td>' . $regRows['engine_no'] . '</td>';
        echo '<td>' . $regRows['frame_no'] . '</td>';
        echo '<td>' . $regRows['color'] . '</td>';
        echo '<td>' . $regRows['registration_number'] . '</td>';
        echo '<td>' . number_format($regRows['sale_price']) . '</td>';
        echo '<td>' . number_format($regRows['max_discount']) . '</td>';
        echo '<td>' . number_format($regRows['min_advance']) . '</td>';
        echo '</tr>';
        echo '</table>';
      }
    }
  }
  if ($type == 'viewInsuranceProductCustomer') {
    $insuranceQuery = "SELECT ins.remarks as insRemarks, pro.id as product_id, pro.engine_no, pro.frame_no, pro.name as model, pro.color, mem.*, loc.name as locationName
		FROM insurance as ins
		JOIN products as pro on ins.product_id = pro.id
		JOIN locations as loc on pro.agent_id = loc.id
		INNER JOIN members as mem on pro.id = mem.product
		WHERE pro.id=:product_id
		ORDER BY ins.created_date DESC
		LIMIT 1";

    $insuranceSql = $db->prepare($insuranceQuery);
    $insuranceSql->execute([':product_id' => $id]);
    $insuranceCount = $insuranceSql->rowCount();

    if ($insuranceCount > 0) {
      $insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($insuranceRows as $insuranceRows) {
        echo "<h5 style='text-transform: uppercase; color:blue;'>{$insuranceRows['fullname']} - {$insuranceRows['type']}</h5>";
        echo '<hr>';

        echo "<div class='large-6 columns'>

				<h5>CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $insuranceRows['id_no'] .
          " </label>
				</div>

				<div class='large-12 columns'>
				<label>Full Name : " .
          $insuranceRows['fullname'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $insuranceRows['contact_no'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Address: " .
          $insuranceRows['address'] .
          "</label>
				</div>
				</div>";

        echo "<div class='large-6 columns'>

				<h5>ALTERNATIVE CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $insuranceRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Name : " .
          $insuranceRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $insuranceRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Relationship : " .
          $insuranceRows['alternative_relationship'] .
          "</label>
				</div>
				</div>";
        echo '<hr>';

        if ($insuranceRows['type'] == 'installment') {
          echo "<div class='large-6 columns'>

					<h5>GURANTOR INFO</h5>";

          echo "<div class='large-12 columns'>
					<label>ID Card # : " .
            $insuranceRows['guarantor_id'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Name : " .
            $insuranceRows['guarantor_name'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Contact # : " .
            $insuranceRows['guarantor_contact'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Address : " .
            $insuranceRows['guarantor_address'] .
            "</label>
					</div>
					</div>";
        }

        echo "<div class='large-6 columns'>
					<div class='large-12 columns'>
					<label style='color:red;'>Remarks : " .
          $insuranceRows['insRemarks'] .
          "</label>
					</div>
					</div>";
        echo '<hr>';

        if ($insuranceRows['financer_id'] != null) {
          echo "<h5>FINANCER INFO <span class='radius success label'>" . $insuranceRows['financer_name'] . '</span></h5>';
          echo "<div class='large-12 columns'>
					<label>Booking Expire Date : " .
            $insuranceRows['booking_expire_date'] .
            "</label>
					</div>";
          echo '<hr>';
        }

        echo "<table class='large-12 columns' style='white-space: nowrap;'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Model:</td>';
        echo '<td>Engine #:</td>';
        echo '<td>Frame #:</td>';
        echo '<td>Color:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . $insuranceRows['model'] . '</td>';
        echo '<td>' . $insuranceRows['engine_no'] . '</td>';
        echo '<td>' . $insuranceRows['frame_no'] . '</td>';
        echo '<td>' . $insuranceRows['color'] . '</td>';
        echo '</tr>';
        echo '</table>';
      }
    }
  }
  if ($type == 'viewRoadworthinessProductCustomer') {
    $rwQuery = "SELECT rw.remarks as rwRemarks, pro.id as product_id, pro.engine_no, pro.frame_no, pro.name as model, pro.color, mem.*, loc.name as locationName
		FROM roadworthiness as rw
		JOIN products as pro on rw.product_id = pro.id
		JOIN locations as loc on pro.agent_id = loc.id
		INNER JOIN members as mem on pro.id = mem.product
		WHERE pro.id=:product_id
		ORDER BY rw.created_date DESC
		LIMIT 1";

    $rwSql = $db->prepare($rwQuery);
    $rwSql->execute([':product_id' => $id]);
    $rwCount = $rwSql->rowCount();

    if ($rwCount > 0) {
      $rwRows = $rwSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($rwRows as $rwRows) {
        echo "<h5 style='text-transform: uppercase; color:blue;'>{$rwRows['fullname']} - {$rwRows['type']}</h5>";
        echo '<hr>';

        echo "<div class='large-6 columns'>

				<h5>CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $rwRows['id_no'] .
          " </label>
				</div>

				<div class='large-12 columns'>
				<label>Full Name : " .
          $rwRows['fullname'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $rwRows['contact_no'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Address: " .
          $rwRows['address'] .
          "</label>
				</div>
				</div>";

        echo "<div class='large-6 columns'>

				<h5>ALTERNATIVE CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $rwRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Name : " .
          $rwRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $rwRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Relationship : " .
          $rwRows['alternative_relationship'] .
          "</label>
				</div>
				</div>";
        echo '<hr>';

        if ($rwRows['type'] == 'installment') {
          echo "<div class='large-6 columns'>

					<h5>GURANTOR INFO</h5>";

          echo "<div class='large-12 columns'>
					<label>ID Card # : " .
            $rwRows['guarantor_id'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Name : " .
            $rwRows['guarantor_name'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Contact # : " .
            $rwRows['guarantor_contact'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Address : " .
            $rwRows['guarantor_address'] .
            "</label>
					</div>
					</div>";
        }

        echo "<div class='large-6 columns'>
					<div class='large-12 columns'>
					<label style='color:red;'>Remarks : " .
          $rwRows['rwRemarks'] .
          "</label>
					</div>
					</div>";
        echo '<hr>';

        if ($rwRows['financer_id'] != null) {
          echo "<h5>FINANCER INFO <span class='radius success label'>" . $rwRows['financer_name'] . '</span></h5>';
          echo "<div class='large-12 columns'>
					<label>Booking Expire Date : " .
            $rwRows['booking_expire_date'] .
            "</label>
					</div>";
          echo '<hr>';
        }

        echo "<table class='large-12 columns' style='white-space: nowrap;'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Model:</td>';
        echo '<td>Engine #:</td>';
        echo '<td>Frame #:</td>';
        echo '<td>Color:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . $rwRows['model'] . '</td>';
        echo '<td>' . $rwRows['engine_no'] . '</td>';
        echo '<td>' . $rwRows['frame_no'] . '</td>';
        echo '<td>' . $rwRows['color'] . '</td>';
        echo '</tr>';
        echo '</table>';
      }
    }
  }
  if ($type == 'viewAnnualFeeProductCustomer') {
    $annualQuery = "SELECT annu.remarks as rwRemarks, pro.id as product_id, pro.engine_no, pro.frame_no, pro.name as model, pro.color, mem.*, loc.name as locationName
		FROM annual_fee as annu
		JOIN products as pro on annu.product_id = pro.id
		JOIN locations as loc on pro.agent_id = loc.id
		INNER JOIN members as mem on pro.id = mem.product
		WHERE pro.id=:product_id
		ORDER BY annu.created_date DESC
		LIMIT 1";

    $annualSql = $db->prepare($annualQuery);
    $annualSql->execute([':product_id' => $id]);
    $annualCount = $annualSql->rowCount();

    if ($annualCount > 0) {
      $annualRows = $annualSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($annualRows as $annualRows) {
        echo "<h5 style='text-transform: uppercase; color:blue;'>{$annualRows['fullname']} - {$annualRows['type']}</h5>";
        echo '<hr>';

        echo "<div class='large-6 columns'>

				<h5>CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $annualRows['id_no'] .
          " </label>
				</div>

				<div class='large-12 columns'>
				<label>Full Name : " .
          $annualRows['fullname'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $annualRows['contact_no'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Address: " .
          $annualRows['address'] .
          "</label>
				</div>
				</div>";

        echo "<div class='large-6 columns'>

				<h5>ALTERNATIVE CUSTOMER INFO</h5>
				<div class='large-12 columns'>
				<label>ID Card # : " .
          $annualRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Name : " .
          $annualRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Contact # : " .
          $annualRows['alternative_id'] .
          "</label>
				</div>

				<div class='large-12 columns'>
				<label>Relationship : " .
          $annualRows['alternative_relationship'] .
          "</label>
				</div>
				</div>";
        echo '<hr>';

        if ($annualRows['type'] == 'installment') {
          echo "<div class='large-6 columns'>

					<h5>GURANTOR INFO</h5>";

          echo "<div class='large-12 columns'>
					<label>ID Card # : " .
            $annualRows['guarantor_id'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Name : " .
            $annualRows['guarantor_name'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Contact # : " .
            $annualRows['guarantor_contact'] .
            "</label>
					</div>";

          echo "<div class='large-12 columns'>
					<label>Address : " .
            $annualRows['guarantor_address'] .
            "</label>
					</div>
					</div>";
        }

        echo "<div class='large-6 columns'>
					<div class='large-12 columns'>
					<label style='color:red;'>Remarks : " .
          $annualRows['rwRemarks'] .
          "</label>
					</div>
					</div>";
        echo '<hr>';

        if ($annualRows['financer_id'] != null) {
          echo "<h5>FINANCER INFO <span class='radius success label'>" . $annualRows['financer_name'] . '</span></h5>';
          echo "<div class='large-12 columns'>
					<label>Booking Expire Date : " .
            $annualRows['booking_expire_date'] .
            "</label>
					</div>";
          echo '<hr>';
        }

        echo "<table class='large-12 columns' style='white-space: nowrap;'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Model:</td>';
        echo '<td>Engine #:</td>';
        echo '<td>Frame #:</td>';
        echo '<td>Color:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . $annualRows['model'] . '</td>';
        echo '<td>' . $annualRows['engine_no'] . '</td>';
        echo '<td>' . $annualRows['frame_no'] . '</td>';
        echo '<td>' . $annualRows['color'] . '</td>';
        echo '</tr>';
        echo '</table>';
      }
    }
  }
}

if ($type == 'getminprice') {
  $sql = 'SELECT * FROM products WHERE id=:id LIMIT 1';
  $q = $db->prepare($sql);
  $q->execute([':id' => $id]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $row) {
    echo $row['min_advance'];
  }
}
if ($type == 'staff') {
  $sql = 'SELECT * FROM sales_staff WHERE id=:id LIMIT 1';
  $q = $db->prepare($sql);
  $q->execute([':id' => $_GET['id']]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $row) {
    echo '<h2>Taken By:</h2>';
    echo "<div class='alert-box'>" . $row['fullname'] . '</div>';
  }
}
if ($type == 'agent') {
  $sql = 'SELECT * FROM locations WHERE id=:id LIMIT 1';
  $q = $db->prepare($sql);
  $q->execute([':id' => $_GET['id']]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $row) {
    echo '<h2>Agent:</h2>';
    echo "<div class='alert-box'>" . $row['name'] . '</div>';
  }
}
if ($type == 'manageproduct') {
  $term = $_GET['term'];

  $productQuery =
    "SELECT pro.*, loc.name as locationName
		FROM products as pro
		JOIN locations as loc on pro.agent_id = loc.id
		WHERE (pro.frame_no LIKE '%" .
    $term .
    "%' OR
		pro.engine_no LIKE '%" .
    $term .
    "%' OR
		pro.color LIKE '%" .
    $term .
    "%' OR
		pro.built_year LIKE '%" .
    $term .
    "%' OR
		pro.name LIKE '%" .
    $term .
    "%')
		ORDER BY id DESC, status ASC LIMIT 25";

  $productSql = $db->prepare($productQuery);
  $productSql->execute();
  $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

  foreach ($productRows as $productRows) {
    echo '<tr>';
    echo '<td>' . $productRows['locationName'] . '</td>';

    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $productRows['id'] . "'>{$productRows['name']} - {$productRows['engine_no']} - {$productRows['color']}</td>";

    if ($productRows['status'] == 'available') {
      echo "<td><span class='radius success label' style='text-transform: uppercase;'>available</span></td>";
    } elseif ($productRows['status'] == 'booked') {
      echo "<td><span class='radius blue label' style='text-transform: uppercase;'>booked</span></td>";
    } elseif ($productRows['status'] == 'sold') {
      echo "<td><span class='radius purple label' style='text-transform: uppercase;'>sold</span></td>";
    } elseif ($productRows['status'] == 'damaged') {
      echo "<td><span class='radius alert label' style='text-transform: uppercase;'>damaged</span></td>";
    } elseif ($productRows['status'] == 'unknown') {
      echo "<td><span class='radius alert label' style='text-transform: uppercase;'>unknown</span></td>";
    } else {
      echo "<td><span class='radius alert label' style='text-transform: uppercase;'></span></td>";
    }

    if ($productRows['conditions'] == 'new') {
      echo "<td><span class='radius success label'>NEW</span></td>";
    } elseif ($productRows['conditions'] == 'used') {
      echo "<td><span class='radius warning label'>USED</span></td>";
    } elseif ($productRows['unknown'] == 'unknown') {
      echo "<td><span class='radius alert label'>Unknown</span></td>";
    } else {
      echo "<td><span class='radius alert label'>DAMAGED</span></td>";
    }

    echo '<td>' . $productRows['registration_number'] . '</td>';
    echo '<td>' . $productRows['remarks'] . '</td>';

    if ($productRows['status'] == 'available') {
      echo "<td>
				<a class='radius label' style='color:white; background-color: blue;' href='" .
        $siteurl .
        'edit-product/' .
        $productRows['id'] .
        "'>Edit</a>
				<a class='radius label' style='color:white; background-color: red;' href='" .
        $siteurl .
        'delete-product/' .
        $productRows['id'] .
        "'>Delete</a>
				</td>";
    } else {
      echo "<td>
				<a class='radius label' style='color:white; background-color: blue;' href='" .
        $siteurl .
        'edit-product/' .
        $productRows['id'] .
        "'>Edit</a>
				</td>";
    }
    echo '</tr>';
  }
}
if ($type == 'viewViolations') {
  $product_id = $_GET['id'];

  echo "<div class='large-12 columns'>";
  echo "<table id='example' class='display nowrap' style='width:100%;'>";
  echo '<thead>';
  echo '<tr>';
  echo "<td>Date</td>
	<td>Reference</td>
	<td>Product</td>
	<td>Reg #</td>
	<td>Amount</td>
	<td>Type</td>
	<td>Status</td>
	<td>Remark</td>
	</tr></thead>";

  $violationQuery = "SELECT vio.*,  vio.type as violation_type,
    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id,
    mem.booked_date, mem.type, mem.sale_type, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.financer_id,
    pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
    FROM violation as vio
    LEFT JOIN member_products as mempro on vio.product_id = mempro.product_id
    LEFT JOIN members as mem on mempro.member_id = mem.id
    LEFT JOIN products as pro on mempro.product_id = pro.id
    LEFT JOIN models as modl on mem.model_id = modl.model_id
    WHERE vio.product_id=:product_id
    ORDER BY vio.created_date DESC";

  $violationSql = $db->prepare($violationQuery);
  $violationSql->execute([':product_id' => $product_id]);
  $violationRows = $violationSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($violationRows as $violationRows) {
    echo '<tr>';
    echo '<td>' . $violationRows['created_date'] . '</td>';
    echo '<td>' . $violationRows['reference'] . '</td>';

    echo "<td style='color: blue;'>{$violationRows['engine_no']}</td>";
    echo '<td>' . $violationRows['registration_number'] . '</td>';
    echo "<td style='text-align:right;'>" . number_format($violationRows['amount'], 2) . '</td>';

    if ($violationRows['violation_type'] == 'parking') {
      echo "<td><span class='radius alert label'>Parking</span></td>";
    } else {
      echo "<td><span class='radius alert label'>Late Fine</span></td>";
    }

    if ($violationRows['status'] == 'customer_paid') {
      echo "<td><span class='radius success label'>Customer Paid</span></td>";
    } elseif ($violationRows['status'] == 'litus_paid') {
      echo "<td><span class='radius success label'>LITUS Paid</span></td>";
    } else {
      echo "<td><span class='radius alert label'>Pending</span></td>";
    }
    echo '<td>' . $violationRows['remarks'] . '</td>';
    echo '</tr>';
  }

  echo '</table>';
  echo '</div>';
}
if ($type == 'viewProductRemarks') {
  $product_id = $_GET['id'];

  echo "<div class='large-12 columns'>
	<div class='large-3 columns'>
	<h6>ADMIN REMARKS</h6>
	<table id='example' class='display nowrap' style='width:100%;'>
	<thead>
	<tr>
	<td>Date</td>
	<td>Added By</td>
	<td>Remark</td>
	</tr>
	</thead>";
  $remarkQuery = "SELECT prorem.*, staff.level
	FROM product_remarks as prorem
	LEFT JOIN sales_staff as staff on prorem.created_by = staff.fullname
	WHERE prorem.product_id=:product_id AND staff.level = 'admin'
	ORDER BY prorem.created_date DESC";

  $remarkSql = $db->prepare($remarkQuery);
  $remarkSql->execute([':product_id' => $product_id]);
  $remarkRows = $remarkSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($remarkRows as $remarkRows) {
    echo '<tr>';
    echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
    echo '<td>' . $remarkRows['created_by'] . '</td>';
    echo '<td>' . $remarkRows['remarks'] . '</td>';
    echo '</tr>';
  }
  echo "</table>
	</div>
	<div class='large-3 columns'>
	<h6>RECOVERY REMARKS</h6>
	<table id='example' class='display nowrap' style='width:100%;'>
	<thead>
	<tr>
	<td>Date</td>
	<td>Added By</td>
	<td>Remark</td>
	</tr>
	</thead>";
  $remarkQuery = "SELECT prorem.*, staff.level
	FROM product_remarks as prorem
	LEFT JOIN sales_staff as staff on prorem.created_by = staff.fullname
	WHERE prorem.product_id=:product_id AND staff.level = 'recovery'
	ORDER BY prorem.created_date DESC";

  $remarkSql = $db->prepare($remarkQuery);
  $remarkSql->execute([':product_id' => $product_id]);
  $remarkRows = $remarkSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($remarkRows as $remarkRows) {
    echo '<tr>';
    echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
    echo '<td>' . $remarkRows['created_by'] . '</td>';
    echo '<td>' . $remarkRows['remarks'] . '</td>';
    echo '</tr>';
  }
  echo "</table>
	</div>
	<div class='large-3 columns'>
	<h6>SALES TEAM REMARKS</h6>
	<table id='example' class='display nowrap' style='width:100%;'>
	<thead>
	<tr>
	<td>Date</td>
	<td>Added By</td>
	<td>Remark</td>
	</tr>
	</thead>";
  $remarkQuery = "SELECT prorem.*, staff.level
	FROM product_remarks as prorem
	LEFT JOIN sales_staff as staff on prorem.created_by = staff.fullname
	WHERE prorem.product_id=:product_id AND staff.level NOT IN ('recovery', 'admin', 'service')
	ORDER BY prorem.created_date DESC";

  $remarkSql = $db->prepare($remarkQuery);
  $remarkSql->execute([':product_id' => $product_id]);
  $remarkRows = $remarkSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($remarkRows as $remarkRows) {
    echo '<tr>';
    echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
    echo '<td>' . $remarkRows['created_by'] . '</td>';
    echo '<td>' . $remarkRows['remarks'] . '</td>';
    echo '</tr>';
  }
  echo "</table>
	</div>
	<div class='large-3 columns'>
	<h6>SERVICE CENTER REMARKS</h6>
	<table id='example' class='display nowrap' style='width:100%;'>
	<thead>
	<tr>
	<td>Date</td>
	<td>Added By</td>
	<td>Remark</td>
	</tr>
	</thead>";
  $remarkQuery = "SELECT prorem.*, staff.level
	FROM product_remarks as prorem
	LEFT JOIN sales_staff as staff on prorem.created_by = staff.fullname
	WHERE prorem.product_id=:product_id AND staff.level = 'service'
	ORDER BY prorem.created_date DESC";

  $remarkSql = $db->prepare($remarkQuery);
  $remarkSql->execute([':product_id' => $product_id]);
  $remarkRows = $remarkSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($remarkRows as $remarkRows) {
    echo '<tr>';
    echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
    echo '<td>' . $remarkRows['created_by'] . '</td>';
    echo '<td>' . $remarkRows['remarks'] . '</td>';
    echo '</tr>';
  }
  echo "</table>
	</div>
	</div>";

  // echo "<table id='example' class='display nowrap' style='width:100%;'>";
  // echo "<thead>";
  // echo "<tr>";
  // echo "<td>Date</td>
  // <td>Added By</td>
  // <td>Remark</td>
  // </tr></thead>";

  // $remarkQuery = "SELECT product_remarks.*, pro.engine_no, pro.frame_no, pro.name as model, pro.registration_number, mem.fullname, mem.id_no, mem.contact_no
  //     FROM product_remarks, (select fullname, id_no, contact_no, product from members group by product) as mem, (select engine_no, frame_no, name, registration_number, id from products group by id) as pro
  //     WHERE product_id = mem.product AND product_id = pro.id AND product_id=:product_id
  //     ORDER BY created_date DESC";

  // $remarkSql = $db->prepare($remarkQuery);
  // $remarkSql->execute(array(':product_id' => $product_id));
  // $remarkRows = $remarkSql->fetchAll(PDO::FETCH_ASSOC);
  // foreach ($remarkRows as $remarkRows) {
  //     echo "<tr>";
  //     echo "<td>" . $remarkRows['created_date'] . "</td>";
  //     echo "<td>" . $remarkRows['created_by'] . "</td>";
  //     echo "<td>" . $remarkRows['remarks'] . "</td>";
  //     echo "</tr>";
  // }

  // echo "</table>";
  echo '</div>';
}
if ($type == 'viewRemarks') {
  $member_id = $_GET['id'];

  echo "<div class='large-12 columns'>
	<table id='example' class='display nowrap' style='width:100%;'>
	<thead>
	<tr>
	<td>Date</td>
    <td>Department</td>
	<td>Added By</td>
	<td>Remark</td>
	</tr>
	</thead>";
  $remarkQuery = "SELECT rem.*, staff.level
	FROM remarks as rem
	LEFT JOIN sales_staff as staff on rem.created_by = staff.fullname
	WHERE rem.member_id=:member_id
	ORDER BY rem.created_date DESC";

  $remarkSql = $db->prepare($remarkQuery);
  $remarkSql->execute([':member_id' => $member_id]);
  $remarkRows = $remarkSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($remarkRows as $remarkRows) {
    if ($remarkRows['level'] == 'root') {
      echo "<tr style='background-color: aquamarine;'>";
      echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
      echo '<td>Management</td>';
      echo '<td>' . $remarkRows['created_by'] . '</td>';
      echo '<td>' . $remarkRows['remarks'] . '</td>';
      echo '</tr>';
    } elseif ($remarkRows['level'] == 'admin') {
      echo "<tr style='background-color: darkgray;'>";
      echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
      echo '<td>Admin Dep.</td>';
      echo '<td>' . $remarkRows['created_by'] . '</td>';
      echo '<td>' . $remarkRows['remarks'] . '</td>';
      echo '</tr>';
    } elseif ($remarkRows['level'] == 'supervisor' || $remarkRows['level'] == 'sales') {
      echo "<tr style='background-color: chartreuse;'>";
      echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
      echo '<td>Sales Dep.</td>';
      echo '<td>' . $remarkRows['created_by'] . '</td>';
      echo '<td>' . $remarkRows['remarks'] . '</td>';
      echo '</tr>';
    } elseif ($remarkRows['level'] == 'recovery') {
      echo "<tr style='background-color: beige;'>";
      echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
      echo '<td>Recovery Dep.</td>';
      echo '<td>' . $remarkRows['created_by'] . '</td>';
      echo '<td>' . $remarkRows['remarks'] . '</td>';
      echo '</tr>';
    } else {
      echo "<tr style='background-color: coral;'>";
      echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
      echo '<td>Service Center Dep.</td>';
      echo '<td>' . $remarkRows['created_by'] . '</td>';
      echo '<td>' . $remarkRows['remarks'] . '</td>';
      echo '</tr>';
    }
  }

  echo '</table>';
  echo '</div>';
}
if ($type == 'availableproduct') {
  $term = $_GET['term'];

  $productQuery =
    "SELECT pro.*, loc.name locationName
        FROM products as pro
        JOIN locations as loc on pro.agent_id = loc.id
        WHERE pro.status=:status AND
		(pro.frame_no LIKE '%" .
    $term .
    "%' OR
		pro.engine_no LIKE '%" .
    $term .
    "%' OR
		pro.built_year LIKE '%" .
    $term .
    "%' OR
		pro.container_number LIKE '%" .
    $term .
    "%' OR
		pro.remarks LIKE '%" .
    $term .
    "%' OR
		pro.registration_number LIKE '%" .
    $term .
    "%' OR
		pro.color LIKE '%" .
    $term .
    "%' OR
		pro.name LIKE '%" .
    $term .
    "%')
        ORDER BY pro.name, pro.color ASC";

  $productSql = $db->prepare($productQuery);
  $productSql->execute([':status' => 'available']);
  $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($productRows as $productRows) {
    echo '<tr>';

    echo '<td>' . $productRows['locationName'] . '</td>';
    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $productRows['id'] . "'>{$productRows['name']} - {$productRows['engine_no']} - {$productRows['color']}</td>";

    echo '<td>' . number_format($productRows['sale_price'], 2) . '</td>';
    echo '<td>' . number_format($productRows['max_discount'], 2) . '</td>';
    echo '<td>' . number_format($productRows['min_advance'], 2) . '</td>';
    echo "<td><span class='radius success label' style='color:white'>Available</span></td>";

    if ($productRows['conditions'] == 'new') {
      echo "<td><span class='radius success label'>NEW</span></td>";
    } elseif ($productRows['conditions'] == 'used') {
      echo "<td><span class='radius warning label'>USED</span></td>";
    } elseif ($productRows['conditions'] == 'damaged') {
      echo "<td><span class='radius alert label'>DAMAGED</span></td>";
    } elseif ($productRows['conditions'] == 'unknown') {
      echo "<td><span class='radius alert label'>Unknown</span></td>";
    } else {
      echo '<td></td>';
    }

    echo '<td>' . $productRows['remarks'] . '</td>';

    echo "<td class='right'>
                    <a class='radius label' style='color:white; background-color: green;' href='" .
      $siteurl .
      'normal-cash-sales/' .
      $productRows['id'] .
      "'>Cash Sale</a>
                    <a class='radius label' style='color:white; background-color: blue;' href='" .
      $siteurl .
      'normal-ijara-sales/' .
      $productRows['id'] .
      "'>Installment</a>
                    <a class='radius label' style='color:white; background-color: purple;' href='" .
      $siteurl .
      'corporate-cash-sales/' .
      $productRows['id'] .
      "'>Corporate</a>
                    </td>";

    echo '</tr>';
  }
}
if ($type == 'managebookings') {
  $term = $_GET['term'];

  $memberQuery =
    "SELECT mem.*, loc.id as location_id, loc.name as showroom, pro.name as model, pro.engine_no, pro.color, proloc.name as productLocation, staff.fullname as staff, mem.type, cop.financer_name
		FROM members as mem
        JOIN locations as loc on mem.agent_id = loc.id
        JOIN products as pro on mem.product = pro.id
        JOIN locations as proloc on pro.agent_id = proloc.id
        JOIN sales_staff as staff on mem.registered_by = staff.id
		LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
        WHERE
		(mem.fullname LIKE '%" .
    $term .
    "%' OR
		mem.id_no LIKE '%" .
    $term .
    "%' OR
		mem.contact_no LIKE '%" .
    $term .
    "%' OR
		mem.guarantor_name LIKE '%" .
    $term .
    "%' OR
		mem.guarantor_contact LIKE '%" .
    $term .
    "%' OR
		cop.financer_name LIKE '%" .
    $term .
    "%' OR
		pro.name LIKE '%" .
    $term .
    "%' OR
		pro.engine_no LIKE '%" .
    $term .
    "%' OR
		staff.fullname LIKE '%" .
    $term .
    "%') AND
		loc.id=:showroom_id
		ORDER BY mem.booked_date DESC LIMIT 25";

  $memberSql = $db->prepare($memberQuery);
  $memberSql->execute([':showroom_id' => $_SESSION['agent_id']]);
  $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($memberRows as $memberRows) {
    echo '<tr>';

    echo '<td>' . $memberRows['showroom'] . '</td>';

    if ($memberRows['type'] == 'cash') {
      echo "<td><span class='radius success label' style='color:white'>CASH</span></td>";
    } else {
      echo "<td><span class='radius primary label' style='color:white'>INSTALLMENT</span></td>";
    }

    echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . 'api.php?type=bookingprices&id=' . $memberRows['id'] . "'>{$memberRows['model']} - {$memberRows['engine_no']} - {$memberRows['productLocation']}</td>";

    if ($memberRows['financer_name'] != '') {
      echo "<td>{$memberRows['fullname']} - {$memberRows['id_no']} - {$memberRows['contact_no']} <span class='radius success label'>" . $memberRows['financer_name'] . '</span></td>';
    } else {
      echo "<td>{$memberRows['fullname']} - {$memberRows['id_no']} - {$memberRows['contact_no']}</td>";
    }
    echo '<td>' . $memberRows['staff'] . '</td>';

    if ($memberRows['status'] == 'sold') {
      echo "<td><span class='radius success label'>SOLD</span></td>";
      echo '<td></td>';
    } elseif ($memberRows['status'] == 'agreement_signed') {
      echo "<td><span class='radius success label'>SIGNED</span></td>";
      echo '<td></td>';
    } elseif ($memberRows['status'] == 'approved') {
      echo "<td><span class='radius success label'>APPROVED</span></td>";

      $recallBtn = '';
      if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id'])) {
        $recallBtn = "<a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a> ";
      }

      if ($memberRows['type'] == 'installment') {
        echo "<td class='right'>
					<a class='radius label' style='color:white; background-color: orange;' href='" .
          $siteurl .
          'sign-agreement/' .
          $memberRows['id'] .
          "'>Sign</a>
					{$recallBtn}<a class='radius label' style='color:white; background-color: red;' href='" .
          $siteurl .
          'refund-bookings/' .
          $memberRows['id'] .
          "'>Refund</a>
					</td>";
      } else {
        echo "<td class='right'>
					{$recallBtn}<a class='radius label' style='color:white; background-color: red;' href='" .
          $siteurl .
          'refund-bookings/' .
          $memberRows['id'] .
          "'>Refund</a>
					</td>";
      }
    } elseif ($memberRows['status'] == 'booked') {
      echo "<td><span class='radius warning label'>BOOKED</span></td>";
      $recallBtn = '';
      if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id'])) {
        $recallBtn = "<a class='radius label' style='color:white; background-color: orange;' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'>Recall</a> ";
      }
      echo "<td class='right'>
				<a class='radius label' style='color:white; background-color: green;' href='" .
        $siteurl .
        'approve-bookings/' .
        $memberRows['id'] .
        "'>Approve</a>
				<a class='radius label payments' style='color:white; background-color: blue;' href='" .
        $siteurl .
        'api.php?type=edit-customer&id=' .
        $memberRows['id'] .
        "'>Edit</a>
				{$recallBtn}<a class='radius label' style='color:white; background-color: red;' href='" .
        $siteurl .
        'refund-bookings/' .
        $memberRows['id'] .
        "'>Refund</a>
				</td>";
    } elseif ($memberRows['status'] == 'awaiting_refund') {
      echo "<td><span class='radius label' style='color:white; background-color: orange;'>AWAITING REFUND</span></td>";
      echo "<td class='right'>
				<a class='radius label' style='color:white; background-color: red;' href='" .
        $siteurl .
        'refund-bookings/' .
        $memberRows['id'] .
        "'>Process Refund</a>
				</td>";
    } elseif ($memberRows['status'] == 'refunded') {
      echo "<td><span class='radius label' style='color:white; background-color: red;'>REFUNDED</span></td>";
      echo "<td class='right'></td>";
    } elseif ($memberRows['status'] == 'expired') {
      echo "<td><span class='radius label' style='color:white; background-color: red;'>EXPIRED</span></td>";
      echo "<td class='right'>
				<a class='radius label payments' style='color:white; background-color: blue;' href='" .
        $siteurl .
        'api.php?type=edit-customer&id=' .
        $memberRows['id'] .
        "'>Edit</a>
				</td>";
    } else {
      echo "<td class='right'></td>";
      echo "<td class='right'></td>";
    }
  }
}
if ($type == 'managedispatch') {
  $term = $_GET['term'];

  $dispatchQuery =
    "select mem.id as member_id, mem.status, pro.id as product_id, mem.booked_date, pro.name as model, pro.engine_no, pro.color, mem.id_no, mem.fullname, mem.contact_no, mem.type, mem.staff_referral, loc.name as location, proloc.name as productLocation, mem.dispatched, mem.dispatched_by, mem.dispatched_date, mem.released, mem.released_by, mem.released_date
		FROM members as mem
		JOIN products as pro on mem.product = pro.id
		JOIN locations as loc on mem.agent_id = loc.id
		JOIN locations as proloc on pro.agent_id = proloc.id
		WHERE (IF(mem.type = 'installment', mem.status = 'agreement_signed', mem.status = 'approved'))  AND
		(mem.id_no LIKE '%" .
    $term .
    "%' OR
		mem.fullname LIKE '%" .
    $term .
    "%' OR
		mem.contact_no LIKE '%" .
    $term .
    "%' OR
		mem.guarantor_name LIKE '%" .
    $term .
    "%' OR
		mem.guarantor_contact LIKE '%" .
    $term .
    "%' OR
		pro.name LIKE '%" .
    $term .
    "%' OR
		pro.engine_no LIKE '%" .
    $term .
    "%')
		ORDER BY mem.booked_date DESC LIMIT 25";

  $dispatchSql = $db->prepare($dispatchQuery);
  $dispatchSql->execute();
  $dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);

  foreach ($dispatchRows as $dispatchRows) {
    echo '<tr>';
    echo '<td>' . $dispatchRows['location'] . '</td>';

    echo '<td>' . date('Y-m-d H:i:s', strtotime($dispatchRows['booked_date'])) . '</td>';
    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $dispatchRows['product_id'] . "'>{$dispatchRows['model']} - {$dispatchRows['engine_no']} - {$dispatchRows['color']}</td>";
    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . 'api.php?type=viewCustomer&id=' . $dispatchRows['member_id'] . "'>{$dispatchRows['fullname']} - {$dispatchRows['id_no']}</td>";

    echo "<td><a class='radius blue label payments' href='" . $siteurl . 'api.php?type=registrationsStatus&id=' . $dispatchRows['product_id'] . "'>View</a></td>";
    echo "<td><a class='radius blue label payments' href='" . $siteurl . 'api.php?type=stickerStatus&id=' . $dispatchRows['product_id'] . "'>View</a></td>";

    if ($dispatchRows['status'] == 'agreement_signed') {
      echo "<td><span class='radius blue label'>YES</span></td>";
    } else {
      echo "<td><span class='radius lightgray label'>NO</span></td>";
    }

    if ($dispatchRows['dispatched'] == 'yes') {
      echo "<td><a class='radius blue label payments' href='" . $siteurl . 'api.php?type=dispatchedStatus&id=' . $dispatchRows['member_id'] . "'>View</a></td>";
    } else {
      echo "<td><span class='radius lightgray label'>NO</span></td>";
    }
    if ($dispatchRows['released'] == 'yes') {
      echo "<td><a class='radius blue label payments' href='" . $siteurl . 'api.php?type=releasedStatus&id=' . $dispatchRows['member_id'] . "'>View</a></td>";
    } else {
      echo "<td><span class='radius lightgray label'>NO</span></td>";
    }

    if (($dispatchRows['type'] == 'installment' || $dispatchRows['status'] == 'agreement_signed' || ($dispatchRows['type'] == 'cash' || $dispatchRows['status'] == 'approved')) && $dispatchRows['dispatched'] == 'no') {
      echo "<td><a class='radius label' style='color:white; background-color: purple;' href='" . $siteurl . 'create-dispatch-note/' . $dispatchRows['member_id'] . "'>Make Dispatch</a></td>";
    } elseif ($dispatchRows['dispatched'] == 'yes') {
      echo "<td>
					<a class='radius label' style='color:white; background-color: purple;' href='" .
        $siteurl .
        'dispatch-release/' .
        $dispatchRows['member_id'] .
        "'>Release</a>
					<a class='radius label' style='color:white; background-color: blue;' target='_blank' href='" .
        $siteurl .
        'print-dispatch-note/' .
        $dispatchRows['member_id'] .
        "'>Print Dispatch</a>
					</td>";
    } elseif ($dispatchRows['status'] == 'sold' && $dispatchRows['dispatched'] == 'yes' && $dispatchRows['released'] == 'yes') {
      echo "<td><a class='radius label' style='color:white; background-color: blue;' target='_blank' href='" . $siteurl . 'print-dispatch-note/' . $dispatchRows['member_id'] . "'>Print Dispatch</a></td>";
    } else {
      echo '<td></td>';
    }
    echo '</tr>';
  }
}
if ($type == 'search_users') {
  $term = $_GET['term'];

  $usersQuery =
    "SELECT users.id, users.id_no, users.contact, users.fullname, users.username, users.status, users.level, loc.name
		FROM sales_staff as users
		JOIN locations as loc on users.agent_id = loc.id
		WHERE users.id_no LIKE '%" .
    $term .
    "%' OR users.contact LIKE '%" .
    $term .
    "%' OR users.fullname LIKE '%" .
    $term .
    "%' OR users.level LIKE '%" .
    $term .
    "%' OR loc.name LIKE '%" .
    $term .
    "%'
		ORDER BY loc.id, users.fullname LIMIT 100";

  $usersSql = $db->prepare($usersQuery);
  $usersSql->execute();
  $usersRows = $usersSql->fetchAll(PDO::FETCH_ASSOC);

  foreach ($usersRows as $usersRows) {
    echo '<tr>';
    echo '<td>' . $usersRows['name'] . '</td>';
    echo '<td>' . $usersRows['level'] . '</td>';
    echo '<td>' . $usersRows['id_no'] . '</td>';
    echo '<td>' . $usersRows['fullname'] . '</td>';
    echo '<td>' . $usersRows['contact'] . '</td>';
    echo '<td>' . $usersRows['username'] . '</td>';
    if ($usersRows['status'] == '1') {
      echo "<td><span class='radius success label' style='color:white'>ACTIVE</span></td>";
    } else {
      echo "<td><span class='radius primary label' style='color:white'>DEACTIVE</span></td>";
    }
    echo "<td><a style='color:orange;' href='" . $siteurl . 'edit-users/' . $usersRows['id'] . "'><u>Edit</u></a></td>";
    echo '</tr>';
  }
}
if ($type == 'registrationsStatus') {
  $product_id = $_GET['id'];
  $regQuery = 'SELECT * FROM registrations WHERE product_id=:product_id';
  $regSql = $db->prepare($regQuery);
  $regSql->execute([':product_id' => $product_id]);
  $regCount = $regSql->rowCount();

  echo '<h5>REGISTRATION</h5>';
  echo "<table class='large-12 columns' style='white-space: nowrap;'>";
  if ($regCount == 0) {
    echo "<tr>
			<td>Reg # : </td>
			<td>PENDING</td>
			</tr>";
  } else {
    $regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($regRows as $regRows) {
      echo "<tr>
			<td>Reg # : </td>
			<td>" .
        $regRows['registration_number'] .
        "</td>
			</tr>";

      echo "<tr>
			<td>Reference # : </td>
			<td>" .
        $regRows['reference'] .
        "</td>
			</tr>";

      echo "<tr>
			<td>Submitted Date : </td>
			<td>" .
        $regRows['submitted_date'] .
        "</td>
			</tr>";

      echo "<tr>
			<td>Collected Date : </td>
			<td>" .
        $regRows['collected_date'] .
        "</td>
			</tr>";

      echo "<tr>
			<td>Remarks : </td>
			<td>" .
        $regRows['remarks'] .
        "</td>
			</tr>";
    }

    echo '</table>';
  }
}
if ($type == 'stickerStatus') {
  $product_id = $_GET['id'];

  $annualQuery = 'SELECT * FROM annual_fee WHERE product_id=:product_id AND sticker_status=:sticker_status';
  $annualSql = $db->prepare($annualQuery);
  $annualSql->execute([':product_id' => $product_id, 'sticker_status' => 'active']);
  $annualCount = $annualSql->rowCount();

  if ($annualCount == 0) {
    echo '<h5>ANNUAL FEE</h5>';
    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    echo "<tr>
			<td>Reg # : </td>
			<td>PENDING</td>
			</tr>";
    echo '</table>';
  } else {
    echo '<h5>ANNUAL FEE</h5>';
    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    $annualRows = $annualSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($annualRows as $annualRows) {
      echo "<tr>
			<td>Valid From : </td>
			<td>" .
        $annualRows['from_date'] .
        "</td>
			</tr>";

      echo "<tr>
			<td>Valid To : </td>
			<td>" .
        $annualRows['to_date'] .
        "</td>
			</tr>";
    }
    echo '</table>';
  }
  echo '<hr>';
  $rwQuery = 'SELECT * FROM roadworthiness WHERE product_id=:product_id AND sticker_status=:sticker_status';
  $rwSql = $db->prepare($rwQuery);
  $rwSql->execute([':product_id' => $product_id, 'sticker_status' => 'active']);
  $rwCount = $rwSql->rowCount();

  if ($rwCount == 0) {
    echo '<h5>ROADWORTHINESS</h5>';
    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    echo "<tr>
			<td>Reg # : </td>
			<td>PENDING</td>
			</tr>";
    echo '</table>';
  } else {
    echo '<h5>ROADWORTHINESS</h5>';
    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    $rwRows = $rwSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rwRows as $rwRows) {
      echo "<tr>
			<td>Valid From : </td>
			<td>" .
        $rwRows['from_date'] .
        "</td>
			</tr>";
      echo "<tr>
			<td>Valid To : </td>
			<td>" .
        $rwRows['to_date'] .
        "</td>
			</tr>";
    }
    echo '</table>';
  }
  echo '<hr>';
  $insuranceQuery = 'SELECT * FROM insurance WHERE product_id=:product_id AND sticker_status=:sticker_status';
  $insuranceSql = $db->prepare($insuranceQuery);
  $insuranceSql->execute([':product_id' => $product_id, 'sticker_status' => 'active']);
  $insuranceCount = $insuranceSql->rowCount();
  if ($insuranceCount == 0) {
    echo '<h5>INSURANCE</h5>';
    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    echo "<tr>
			<td>Reg # : </td>
			<td>PENDING</td>
			</tr>";
    echo '</table>';
  } else {
    echo '<h5>ROADWORTHINESS</h5>';
    echo "<table class='large-12 columns' style='white-space: nowrap;'>";
    $insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($insuranceRows as $insuranceRows) {
      echo "<tr>
			<td>Valid From : </td>
			<td>" .
        $insuranceRows['from_date'] .
        "</td>
			</tr>";

      echo "<tr>
			<td>Valid To : </td>
			<td>" .
        $insuranceRows['to_date'] .
        "</td>
			</tr>";
    }
    echo '</table>';
  }
}
if ($type == 'dispatchedStatus') {
  $member_id = $_GET['id'];

  $dispatchQuery = "SELECT mem.*, dis_staff.fullname as dispatched_by
	FROM members as mem
	JOIN sales_staff as dis_staff on mem.dispatched_by = dis_staff.id
	WHERE mem.id=:member_id LIMIT 1";
  $dispatchSql = $db->prepare($dispatchQuery);
  $dispatchSql->execute([':member_id' => $member_id]);

  echo '<h4>DISPATCH STATUS </h4>';
  echo "<table class='large-12 columns' style='white-space: nowrap;'>";
  $dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($dispatchRows as $dispatchRows) {
    echo "<tr>
		<td>Dispatched Date : </td>
		<td>" .
      $dispatchRows['dispatched_date'] .
      "</td>
		</tr>";
    echo "<tr>
		<td>Dispatched By : </td>
		<td>" .
      $dispatchRows['dispatched_by'] .
      "</td>
		</tr>";
  }
  echo '</table><hr>';

  $releasedQuery = "SELECT mem.*, rel_staff.fullname as released_by
	FROM members as mem
	JOIN sales_staff as rel_staff on mem.released_by = rel_staff.id
	WHERE mem.id=:member_id LIMIT 1";
  $releasedSql = $db->prepare($releasedQuery);
  $releasedSql->execute([':member_id' => $member_id]);

  echo '<h4>RELEASED STATUS </h4>';
  echo "<table class='large-12 columns' style='white-space: nowrap;'>";
  $releasedRows = $releasedSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($releasedRows as $releasedRows) {
    echo "<tr>
		<td>Released Date : </td>
		<td>" .
      $releasedRows['released_date'] .
      "</td>
		</tr>";

    echo "<tr>
		<td>Released By : </td>
		<td>" .
      $releasedRows['released_by'] .
      "</td>
		</tr>";
  }
  echo '</table>';
}
if ($type == 'approvecustomers') {
  $term = $_GET['term'];

  $productQuery = "SELECT * FROM members WHERE status='booked' AND type='installment' AND fullname LIKE '%" . $term . "%' OR id_no LIKE '%" . $term . "%' OR contact_no LIKE '%" . $term . "%' ORDER by id ASC";
  $productSql = $db->prepare($productQuery);
  $productSql->execute();
  $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

  foreach ($productRows as $productRows) {
    echo '<tr>';

    $agentQuery = "SELECT * FROM locations WHERE id='" . $productRows['agent_id'] . "' LIMIT 1";
    $locationsql = $db->prepare($agentQuery);
    $locationsql->execute();
    $agentRows = $locationsql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($agentRows as $agentRows) {
      echo '<td>' . $agentRows['name'] . '</td>';
    }

    echo '<td>' . $productRows['name'] . '</td>';
    echo '<td>' . $productRows['engine_no'] . '</td>';
    echo '<td>' . $productRows['frame_no'] . '</td>';
    echo '<td>' . $productRows['color'] . '</td>';

    if ($productRows['status'] == '0') {
      echo "<td><span class='radius success label'>AVAILABLE</span></td>";
    } else {
      echo "<td><span class='radius alert label'>SOLD</span></td>";
    }

    if ($productRows['conditions'] == 'new') {
      echo "<td><span class='radius success label'>NEW</span></td>";
    } elseif ($productRows['conditions'] == 'used') {
      echo "<td><span class='radius warning label'>USED</span></td>";
    } elseif ($productRows['conditions'] == 'unknown') {
      echo "<td><span class='radius alert label'>Unknown</span></td>";
    } else {
      echo "<td><span class='radius alert label'>DAMAGED</span></td>";
    }

    echo '<td>' . $productRows['container_number'] . '</td>';
    echo '<td>' . $productRows['registration_number'] . '</td>';
    echo '<td>' . $productRows['remarks'] . '</td>';

    if ($productRows['status'] == '0') {
      echo "<td>
				<a class='radius primary label'  href='" .
        $siteurl .
        'edit-product/' .
        $productRows['id'] .
        "'>Edit</a>
				<a class='radius info label' href='" .
        $siteurl .
        'delete-product/' .
        $productRows['id'] .
        "'>Delete</a>
				</td>";
    } else {
      echo '<td></td>';
    }
    echo '</tr>';
  }
}
if ($type == 'customersearchbyidjson') {
  $result = [];
  $term = $_GET['term'];
  echo $term;

  $customerQuery =
    "SELECT * FROM members
		WHERE id_no LIKE '%" .
    $term .
    "%' OR
		guarantor_id LIKE '%" .
    $term .
    "%' OR
		alternative_id LIKE '%" .
    $term .
    "%' OR
		ORDER by id ASC";
  $customerSql = $db->prepare($customerQuery);
  $customerSql->execute();
  $customerRows = $customerSql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($customerRows as $customerRows) {
    $result[] = $customerRows['fullname'];
  }
  echo json_encode($result);
}
if ($type == 'extensive-search') {
  $term = $_GET['term'];

  $productQuery =
    "SELECT * FROM products
		WHERE frame_no LIKE '%" .
    $term .
    "%' OR engine_no LIKE '%" .
    $term .
    "%' OR name LIKE '%" .
    $term .
    "%' ORDER BY id DESC, status ASC LIMIT 50";
  $productSql = $db->prepare($productQuery);
  $productSql->execute();
  $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

  foreach ($productRows as $productRows) {
    echo '<tr>';
    echo '<td>' . $productRows['name'] . '</td>';
    echo '<td>' . $productRows['engine_no'] . '</td>';
    echo '<td>' . $productRows['frame_no'] . '</td>';
    echo '<td>' . $productRows['color'] . '</td>';

    if ($productRows['status'] == '0') {
      echo "<td><span class='radius success label'>FREE</span></td>";
    } else {
      echo "<td><span class='radius alert label'>SOLD</span></td>";
    }
    echo '<td>' . $productRows['registration_number'] . '</td>';
    echo '<td>' . $productRows['remarks'] . '</td>';
    echo "<td>
			<a class='radius primary label'  href='" .
      $siteurl .
      'edit-product/' .
      $productRows['id'] .
      "'>Edit</a>
			<a class='radius info label' href='" .
      $siteurl .
      'delete-product/' .
      $productRows['id'] .
      "'>Delete</a>
			</td>";
    echo '</tr>';
  }

  // foreach($rows as $row) {
  //     echo "<tr>";
  //     echo "<td>".$row['name']."</td>";
  //     echo "<td>".$row['engine_no']."</td>";
  //     echo "<td>".$row['frame_no']."</td>";
  //     echo "<td>".$row['color']."</td>";

  //     if($row['status'] == "1") {
  //         $sql2 = "SELECT * from installments WHERE product_id='".$row['id']."' LIMIT 1";
  //         $qq = $db->prepare($sql2);
  //         $qq->execute();
  //         $instRows = $qq->fetchAll(PDO::FETCH_ASSOC);
  //         foreach($instRows as $instRows) {
  //             echo "<td><a class='button payments highlight tiny' href='".$siteurl."customer/".$instRows['user']."'>view customer</a>";
  //         }
  //     }
  //     else if($row['status'] == "2") {
  //         echo "<td><a class='payments button alert tiny' href='".$siteurl."customer/".$row['user']."'>view customer</a>";
  //     }
  //     else {
  //         $sql2 = "SELECT * FROM members WHERE product='".$row['id']."' LIMIT 1";
  //         $qq = $db->prepare($sql2);
  //         $qq->execute();
  //         $rowCount = $qq->rowCount();

  //         if($rowCount == 1) {
  //             echo "<td><span class='label alert radius'>Booked</span>";
  //         }
  //         else {
  //             echo "<td><span class='radius success label'>Available</span></td>";
  //         }
  //     }

  //     echo "<td>".$row['registration_number']."</td>";
  //     echo "<td><a href='".$siteurl."edit-product/".$row['id']."' class='tiny button'>Edit</a> ";
  //     echo "<a class='tiny button info'>Delete</a></td>";
  //     echo "</tr>";
  // }
}
if ($type == 'delete-customer-full') {
  $customertype = $_GET['customer_type'];

  if ($customertype == 'installment') {
    $installment_id = '';
    $product = '';

    try {
      $sql = 'SELECT * FROM installments WHERE user=:user LIMIT 1';
      $q = $db->prepare($sql);
      $q->execute([':user' => $_GET['id']]);
      $rowCount = $q->rowCount();
      if ($rowCount == 0) {
        echo 'Sory';
        die();
      }
      $rows = $q->fetchAll(PDO::FETCH_ASSOC);
      foreach ($rows as $row) {
        $installment_id = $row['id'];
        $product = $row['product_id'];
      }

      $sql = 'DELETE FROM installments WHERE id=:installment';
      $q = $db->prepare($sql);
      $q->execute([':installment' => $installment_id]);
      $sql = 'DELETE from payments WHERE installment_id=:installment LIMIT 1';
      $q = $db->prepare($sql);
      $q->execute([':installment' => $installment_id]);

      $sql = 'DELETE FROM members WHERE id=:id';
      $q = $db->prepare($sql);
      $q->execute([':id' => $_GET['id']]);

      $sql = "UPDATE products SET status='0', booked='', user='' WHERE id=:product";
      $q = $db->prepare($sql);
      $q->execute([':product' => $product]);

      $sql = 'DELETE FROM payment_logs WHERE user=:user';
      $q = $db->prepare($sql);
      $q->execute([':user' => $_GET['id']]);

      $sql = 'DELETE FROM agreements WHERE user=:user';
      $q = $db->prepare($sql);
      $q->execute([':user' => $_GET['id']]);

      $sql = 'DELETE FROM attachements WHERE user_id=:user';
      $q = $db->prepare($sql);
      $q->execute([':user' => $_GET['id']]);
    } catch (PDOException $e) {
      echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
    }

    echo "<div class='alert-box success'>customer & related info cleared</div>";
    echo "<div class='alert-box success'>Installment removed</div>";
    echo "<div class='alert-box success'>product released</div>";
    echo "<div class='alert-box success'>Payment History Cleared</div>";
    echo "<div class='alert-box success'>Agreements Deleted</div>";
    echo "<div class='alert-box success'>Attachments Deleted</div>";
    echo "<div class='alert-box success'>Due Payment Logs Deleted</div>";
  }

  if ($customertype == 'cash') {
    try {
      $sql = 'SELECT * FROM members WHERE id=:id LIMIT 1';
      $q = $db->prepare($sql);
      $q->execute([
        ':id' => $_GET['id'],
      ]);

      $rows = $q->fetchAll(PDO::FETCH_ASSOC);
      foreach ($rows as $row) {
        $product = $row['product'];

        $sql = 'DELETE FROM members WHERE id=:id';
        $q = $db->prepare($sql);
        $q->execute([':id' => $_GET['id']]);

        if (empty($row['product'])) {
          $sql = "UPDATE products SET status='0', booked='', user='' WHERE user=:product";
          $q = $db->prepare($sql);
          $q->execute([':product' => $row['id']]);
        } else {
          $sql = "UPDATE products SET status='0', booked='', user='' WHERE id=:product";
          $q = $db->prepare($sql);
          $q->execute([':product' => $product]);
        }

        $sql = 'DELETE from payments WHERE user=:installment LIMIT 1';
        $q = $db->prepare($sql);
        $q->execute([':installment' => $row['id']]);

        $sql = 'DELETE FROM payment_logs WHERE user=:user';
        $q = $db->prepare($sql);
        $q->execute([':user' => $_GET['id']]);

        $sql = 'DELETE FROM agreements WHERE user=:user';
        $q = $db->prepare($sql);
        $q->execute([':user' => $_GET['id']]);

        $sql = 'DELETE FROM attachements WHERE user_id=:user';
        $q = $db->prepare($sql);
        $q->execute([':user' => $_GET['id']]);
      }
    } catch (PDOException $e) {
      echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
    }
    echo "<div class='alert-box'>Cash Customer</div>";
    echo "<div class='alert-box success'>Customer Removed</div>";
    echo "<div class='alert-box success'>Payment Logs Cleared</div>";
    echo "<div class='alert-box success'>Product Release</div>";
  }
}
if ($type == 'add-productremarks-view') {
  echo "<div class='large-12 columns' id='customerResult'>";
  echo "<input type='hidden' name='productId' id='productId' value='" . $_GET['id'] . "'>";
  echo "<div class='large-12 columns'>
		<label>Remarks :</label>
		<textarea id=remarks name='remarks' rows='4' cols='50'></textarea>
		</div>";

  echo "<a href='javascript:productremarksValidate();' class='small button info'>Add</a>";
  echo '</div>';
}
if ($type == 'add-remarks-view') {
  echo "<div class='large-12 columns' id='customerResult'>";
  echo "<input type='hidden' name='member_id' id='member_id' value='" . $_GET['id'] . "'>";
  echo "<div class='large-12 columns'>
		<label>Remarks :</label>
		<textarea id=remarks name='remarks' rows='4' cols='50'></textarea>
		</div>";

  echo "<a href='javascript:remarksValidate();' class='small button info'>Add</a>";
  echo '</div>';
}
if ($type == 'add-productremarks') {
  try {
    $sql = 'INSERT INTO product_remarks(remarks, created_date, created_by, product_id) VALUES (:remarks, :created_date, :created_by, :product_id)';
    $q = $db->prepare($sql);
    $q->execute([
      ':remarks' => $_GET['remarks'],
      ':created_date' => date('Y-m-d H:i:s'),
      ':created_by' => $_SESSION['staffname'],
      ':product_id' => $_GET['id'],
    ]);
    echo "<div class='alert-box success'>Remarks added, Now You can close this window</div>";
  } catch (PDOException $e) {
    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
  }
}

if ($type == 'add-remarks') {
  try {
    $checkQuery = 'SELECT * FROM remarks WHERE member_id=:member_id AND remarks=:remarks AND created_date=:created_date AND created_by=:created_by LIMIT 1';
    $checkSql = $db->prepare($checkQuery);
    $checkSql->execute([
      ':member_id' => $_GET['id'],
      ':remarks' => $_GET['remarks'],
      ':created_date' => date('Y-m-d H:i:s'),
      ':created_by' => $_SESSION['staffname'],
    ]);

    $checkCount = $checkSql->rowCount();
    if ($checkCount == 0) {
      $sql = 'INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)';
      $q = $db->prepare($sql);
      $q->execute([
        ':remarks' => $_GET['remarks'],
        ':created_date' => date('Y-m-d H:i:s'),
        ':created_by' => $_SESSION['staffname'],
        ':member_id' => $_GET['id'],
      ]);

      echo "<div class='alert-box success'>Remarks added, Now You can close this window</div>";
    }
  } catch (PDOException $e) {
    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
  }
}

if ($type == 'edit_sale_view') {
  $memberQuery = 'SELECT * FROM members WHERE id=:member_id LIMIT 1';
  $memberSql = $db->prepare($memberQuery);
  $memberSql->execute([':member_id' => $_GET['id']]);
  $memberCount = $memberSql->rowCount();

  if ($memberCount == 1) {
    $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

    foreach ($memberRows as $memberRows) {
      echo "<div class='large-12 columns' id='customerResult'>";
      echo "<input type='hidden' id='member_id' value='" . $_GET['id'] . "'>";
      echo "<input type='hidden' id='member_type' value='" . $memberRows['type'] . "'>";

      if ($memberRows['type'] == 'corporate') {
        echo '<h5>CORPORATE SALE DETAILS<h5>';
        echo '<hr>';

        echo "<div class='large-6 columns'>
					<label>Booked Date:</label>
					<input type='text' id='booked_date' value='" .
          $memberRows['booked_date'] .
          "'>
					</div>";

        echo "<div class='large-6 columns'>
					<label>Price:</label>
					<input type='text' id='sale_price' value='" .
          $memberRows['sale_price'] .
          "'>
					</div>";

        echo "<div class='large-6 columns'>
					<label>Max Discount:</label>
					<input type='text' id='max_discount' value='" .
          $memberRows['max_discount'] .
          "'>
					</div>";
      } elseif ($memberRows['type'] == 'cash') {
        echo '<h5>CASH SALE DETAILS<h5>';
        echo '<hr>';

        echo "<div class='large-6 columns'>
					<label>Booked Date:</label>
					<input type='text' id='booked_date' value='" .
          $memberRows['booked_date'] .
          "'>
					</div>";

        echo "<div class='large-6 columns'>
					<label>Price:</label>
					<input type='text' id='sale_price' value='" .
          $memberRows['sale_price'] .
          "'>
					</div>";

        echo "<div class='large-6 columns'>
					<label>Max Discount:</label>
					<input type='text' id='max_discount' value='" .
          $memberRows['max_discount'] .
          "'>
					</div>";
      } else {
        echo '<h5>INSTALLMENT SALE DETAILS<h5>';
        echo '<hr>';

        $installmentQuery = 'SELECT * FROM installments WHERE user=:member_id LIMIT 1';
        $installmentSql = $db->prepare($installmentQuery);
        $installmentSql->execute([':member_id' => $memberRows['id']]);
        $installmentCount = $installmentSql->rowCount();
        echo "<input type='hidden' id='installmentCount' value='" . $installmentCount . "'>";

        if ($installmentCount > 0) {
          $installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);

          foreach ($installmentRows as $installmentRows) {
            echo "<div class='large-6 columns'>
						<label>Next Due Date:</label>
						<input type='text' id='next_due_date' value='" .
              $installmentRows['next_due_date'] .
              "'>
						</div>";

            echo "<div class='large-6 columns'>
						<label>Balance:</label>
						<input type='text' id='balance' value='" .
              $installmentRows['balance'] .
              "'>
						</div>";

            echo "<div class='large-6 columns'>
						<label>Monthly Pay:</label>
						<input type='text' id='monthly_payment' value='" .
              $installmentRows['monthly_payment'] .
              "'>
						</div>";

            echo "<div class='large-6 columns'>
						<label>Duration:</label>
						<input type='text' id='duration' value='" .
              $installmentRows['duration'] .
              "'>
						</div>";
          }
        } else {
          echo "<div class='large-6 columns'>
					<label>Booked Date:</label>
					<input type='text' id='booked_date' value='" .
            $memberRows['booked_date'] .
            "'>
					</div>";

          echo "<div class='large-6 columns'>
					<label>Price:</label>
					<input type='text' id='sale_price' value='" .
            $memberRows['sale_price'] .
            "'>
					</div>";

          echo "<div class='large-6 columns'>
					<label>Max Discount:</label>
					<input type='text' id='max_discount' value='" .
            $memberRows['max_discount'] .
            "'>
					</div>";

          echo "<div class='large-6 columns'>
					<label>Duration:</label>
					<input type='text' id='installment_duration' value='" .
            $memberRows['installment_duration'] .
            "'>
					</div>";

          echo "<div class='large-6 columns'>
					<label>Min Advance:</label>
					<input type='text' id='min_advance' value='" .
            $memberRows['min_advance'] .
            "'>
					</div>";
        }
      }

      echo '<hr>';
      echo "<a href='javascript:validate_edit_sale();' class='small button info' style='margin-top:25px;'>Update</a>";
      echo '</div>';
    }
  }
}
if ($type == 'edit_sale') {
  try {
    $memberType = $_GET['member_type'];
    $installmentCount = $_GET['installmentCount'];

    if ($memberType == 'cash' || $memberType == 'corporate') {
      $memQuery = 'UPDATE members SET sale_price=:sale_price, max_discount=:max_discount, booked_date=:booked_date WHERE id=:member_id LIMIT 1';
      $memSql = $db->prepare($memQuery);
      $memSql->execute([
        ':sale_price' => $_GET['sale_price'],
        ':max_discount' => $_GET['max_discount'],
        ':booked_date' => $_GET['booked_date'],
        ':member_id' => $_GET['id'],
      ]);
    } else {
      if ($installmentCount > 0) {
        $memQuery = 'UPDATE members SET sale_price=:sale_price, max_discount=:max_discount, min_advance=:min_advance, installment_duration=:installment_duration WHERE id=:member_id LIMIT 1';
        $memSql = $db->prepare($memQuery);
        $memSql->execute([
          ':sale_price' => $_GET['sale_price'],
          ':max_discount' => $_GET['max_discount'],
          ':min_advance' => $_GET['min_advance'],
          ':installment_duration' => $_GET['duration'],
          ':member_id' => $_GET['id'],
        ]);

        $instQuery = 'UPDATE installments SET next_due_date=:next_due_date, balance=:balance, monthly_payment=:monthly_payment, duration=:duration WHERE user=:member_id LIMIT 1';
        $instSql = $db->prepare($instQuery);
        $instSql->execute([
          ':next_due_date' => $_GET['next_due_date'],
          ':balance' => $_GET['balance'],
          ':monthly_payment' => $_GET['monthly_payment'],
          ':duration' => $_GET['duration'],
          ':member_id' => $_GET['id'],
        ]);
      } else {
        $memQuery = 'UPDATE members SET sale_price=:sale_price, max_discount=:max_discount, min_advance=:min_advance, installment_duration=:installment_duration, booked_date=:booked_date WHERE id=:member_id LIMIT 1';
        $memSql = $db->prepare($memQuery);
        $memSql->execute([
          ':sale_price' => $_GET['sale_price'],
          ':max_discount' => $_GET['max_discount'],
          ':min_advance' => $_GET['min_advance'],
          ':booked_date' => $_GET['booked_date'],
          ':installment_duration' => $_GET['installment_duration'],
          ':member_id' => $_GET['id'],
        ]);
      }
    }

    echo "<div class='alert-box success'>Installment Updated, Now You can close this window</div>";
  } catch (PDOException $e) {
    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
  }
}
if ($type == 'release') {
  $sql = 'SELECT * FROM members WHERE id=:id LIMIT 1';
  $q = $db->prepare($sql);
  $q->execute([':id' => $_GET['id']]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $row) {
    $query = "UPDATE products SET status='0', booked='' WHERE id='" . $row['product'] . "' LIMIT 1";
    $qq = $db->prepare($query);
    $qq->execute();
    echo "<div class='alert-box success large-12 columns'>Product Released</div>";
    $query = "DELETE FROM members WHERE id='" . $row['id'] . "' LIMIT 1";
    $qq = $db->prepare($query);
    $qq->execute();
    echo "<div class='large-12 columns alert-box alert'>Customer Removed</div>";
  }
}
if ($type == 'payment-log') {
  $sql = 'SELECT * FROM payment_logs WHERE user=:user AND payment_date=:date ORDER by id DESC';
  $q = $db->prepare($sql);
  $q->execute([
    ':user' => $_GET['id'],
    ':date' => $_GET['date'],
  ]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  echo "<table class='large-12 columns'>";
  echo '<thead>';
  echo '<tr>';
  echo '<td>Last Update Date:</td>';
  echo '<td>Status</td>';
  echo '<td>Updated by</td>';
  echo '</tr>';
  echo '</thead>';
  foreach ($rows as $row) {
    echo '<tr>';
    echo '<td>' . $row['created_at'] . '</td>';
    echo '<td>' . $row['status'] . '</td>';
    $query = "SELECT * FROM sales_staff WHERE id='" . $row['taken_by'] . "' LIMIT 1";
    $qq = $db->prepare($query);
    $qq->execute();
    $instRows = $qq->fetchAll(PDO::FETCH_ASSOC);
    foreach ($instRows as $instRows) {
      echo '<td>' . $instRows['fullname'] . '</td>';
    }
    echo '</tr>';
  }

  echo '</table>';
}
if ($type == 'update-log') {
  $date = $_GET['date'];
  $user = $_GET['id'];
  echo '<h2>Update Pending Status</h2>';

  echo "<div class='large-12 panel' id='paymentResult'>";
  echo "<input type='text' name='status' id='paymentstatus'>";
  echo "<input type='hidden' id='paymentuser' value='" . $user . "'>";
  echo "<input type='hidden' id='paymentdate' value='" . $date . "'>";
  echo "<a href='javascript:updatelog();' id='paymentupdate' class='tiny button'>Update</a>";
}
if ($type == 'save-log') {
  $taken_by = $_SESSION['staff_id'];
  $date = $_GET['date'];
  $user = $_GET['id'];
  $status = $_GET['status'];
  $sql = 'INSERT into payment_logs(user,status,payment_date,taken_by) VALUES(:user,:status,:payment_date,:taken_by)';
  $q = $db->prepare($sql);
  $q->execute([
    ':user' => $user,
    ':status' => $status,
    ':payment_date' => $date,
    ':taken_by' => $taken_by,
  ]);
  echo "<div class='alert-box success'>Log Updated, Now you can close this window</div>";
}
if ($type == 'data-installments') {
  if (preg_match('/root/', $_SESSION['user_level'])) {
    $sql = 'SELECT * FROM installments WHERE agent_id=:id';
    $q = $db->prepare($sql);
    $q->execute([':id' => $_GET['id']]);
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    echo "<table class='large-12 columns'> <thead><tr><td>Date</td><td>Advance</td><td>Monthly</td><td>Duration</td><td>Product</td></tr></thead>";
    foreach ($rows as $row) {
      echo '<tr>';
      echo '<td>' . $row['date'] . '</td>';
      echo '<td>' . $row['first_payment'] . '</td>';
      echo '<td>' . $row['monthly_payment'] . '</td>';
      echo '<td>' . $row['duration'] . '</td>';

      $query = "SELECT * FROM products WHERE id='" . $row['product_id'] . "' LIMIT 1";
      $qq = $db->prepare($query);
      $qq->execute();
      $instRows = $qq->fetchAll(PDO::FETCH_ASSOC);
      foreach ($instRows as $instRows) {
      }
      echo '</tr>';
    }
    echo '</table>';
    try {
      $sql = 'SELECT balance,agent_id, SUM(balance) as total FROM installments WHERE agent_id=:id';
      $q = $db->prepare($sql);
      $q->execute([':id' => $_GET['id']]);
      $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
      echo '' . $e . '';
    }
    foreach ($rows as $rows) {
      echo '<h4>Total Balance: ' . $rows['total'] . '</h4>';
    }
  }
}
if ($type == 'data-members') {
  if (preg_match('/root/', $_SESSION['user_level'])) {
    $sql = 'SELECT * FROM members WHERE agent_id=:id ORDER by type ASC';
    $q = $db->prepare($sql);
    $q->execute([':id' => $_GET['id']]);
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    $i = 1;
    echo "<table class='large-12 columns'>";
    echo '<thead><tr><td>#</td><td>Name</td><td>Contact</td><td>ID Card</td><td>Type:</td><td>Actions</td></tr></thead>';
    foreach ($rows as $row) {
      echo '<tr><td>' . $i . '</td><td>' . $row['fullname'] . '</td><td>' . $row['contact_no'] . '</td><td>' . $row['id_no'] . '</td>';
      echo '<td>' . $row['type'] . '</td>';
      echo "<td><a class='tiny button' href='" . $siteurl . 'customer/' . $row['id'] . "'>View</a></td></tr>";
      $i++;
    }
    echo '</table>';
  }
}

if ($type == 'approve') {
  $sms = $_GET['sms'];
  if ($sms == 'yes') {
    try {
      $sql = "UPDATE members SET status='approved' WHERE id=:id  LIMIT 1";
      $q = $db->prepare($sql);
      $q->execute([':id' => $_GET['id']]);
      echo "<div class='success alert-box'>Customer Has Been Approved</div>";
    } catch (PDOException $e) {
      echo '' . $e . '';
    }

    try {
      $sql = 'SELECT * FROM members WHERE id=:id LIMIT 1';
      $q = $db->prepare($sql);
      $q->execute([':id' => $_GET['id']]);
      $rows = $q->fetchAll(PDO::FETCH_ASSOC);
      foreach ($rows as $row) {
        include 'nexmo/NexmoMessage.php';

        // Step 1: Declare new NexmoMessage.
        $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
        $msg = urldecode('Dear ' . $row['fullname'] . ', your application has been approved. To proceed with your installment please visit our showroom at Janvaree Magu %0ALitus Automobiles');

        //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

        // Step 2: Use sendText( $to, $from, $message ) method to send a message.
        $info = $nexmo_sms->sendText('+960' . $row['contact_no'] . '', 'Litus', $msg);

        // Step 3: Display an overview of the message
        echo $nexmo_sms->displayOverview($info);
      }
    } catch (PDOException $e) {
      echo '' . $e . '';
    }
  } else {
    try {
      $sql = "UPDATE members SET status='approved' WHERE id=:id  LIMIT 1";
      $q = $db->prepare($sql);
      $q->execute([':id' => $_GET['id']]);
      echo "<div class='success alert-box'>Customer Has Been Approved Without SMS Notification</div>";
    } catch (PDOException $e) {
      echo '' . $e . '';
    }
  }
}

if ($type == 'master_search') {
  try {
    $proQuery =
      "SELECT pro.*, loc.name as locationName
        FROM products as pro
        JOIN locations as loc on pro.agent_id = loc.id
        WHERE pro.engine_no LIKE '%" .
      $id .
      "%' OR
		pro.frame_no LIKE '%" .
      $id .
      "%' OR
        pro.registration_number LIKE '%" .
      $id .
      "%'
		LIMIT 4";

    $proSql = $db->prepare($proQuery);
    $proSql->execute();
    $proCount = $proSql->rowCount();

    if ($proCount > 0) {
      $proRows = $proSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($proRows as $proRows) {
        if ($proRows['status'] == 'available') {
          echo "<div class='list'>";
          echo "<span style='font-size: large; color:green; font-weight:bold;'>{$proRows['name']} | {$proRows['engine_no']}";
          if (!empty($proRows['registration_number'])) {
            echo " (Reg # :{$proRows['registration_number']})";
          }
          echo '<br></span>';

          echo "<div style='float:left; font-size: small;'>
                    Color : {$proRows['color']} <br>
                    Remarks : {$proRows['remarks']}<br>
                    Location : {$proRows['locationName']}<br>
                    </div>";

          echo "<div style='float:right; font-size: small; text-align: end;'>
                    Status : <b>{$proRows['status']}</b><br>
                    Condition : <b>{$proRows['conditions']}</b><br>
                    Built Year : <b>{$proRows['built_year']}</b><br>
                    </div>";

          echo '</div>';
        } else {
          $memQuery =
            "SELECT mem.id, mem.fullname, mem.id_no, mem.address, mem.status, mem.type, mem.sale_type, mem.booked_date, mem.booking_expire_date, pro.name, pro.engine_no, pro.frame_no, pro.registration_number,
                    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, CONCAT('CUS-', LPAD(mem.id, 6, 0)) as customerCode
                    FROM members as mem
                    LEFT JOIN member_products as mempro on mem.id=mempro.member_id
                    LEFT JOIN products as pro on mempro.product_id=pro.id
                    LEFT JOIN models as modl on mem.model_id = modl.model_id
                    WHERE mempro.product_id LIKE '%" .
            $proRows['id'] .
            "%' OR
                    CONCAT('CUS-', LPAD(mem.id, 6, 0)) LIKE '%" .
            $id .
            "%' OR
                    mem.fullname LIKE '%" .
            $id .
            "%' OR
                    mem.contact_no LIKE '%" .
            $id .
            "%' OR
                    mem.id_no LIKE '%" .
            $id .
            "%'
                    ORDER BY mem.id DESC
                    LIMIT 5";

          $memSql = $db->prepare($memQuery);
          $memSql->execute();
          $memCount = $memSql->rowCount();

          if ($memCount > 0) {
            $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memRows as $memRows) {
              if (empty($memRows['member_product_id'])) {
                echo "<div class='list'>";
                echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

                if (!empty($memRows['registration_number'])) {
                  echo " <b>({$memRows['registration_number']})</b> | ";
                }

                echo "<br>
                                <div style='float:left; font-size: small;'>
                                Product : {$memRows['model_name']} | {$memRows['model_name']} | * NO PRODUCT ASSIGNED YET *<br>
                                Booked Date : " .
                  date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
                  ' | Expire Date : ' .
                  date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
                  "<br>
                                Address : {$memRows['address']}
                                </div>

                                <div style='float:right; font-size: small; text-align: end;'>
                                Status : <b>{$memRows['status']}</b><br>
                                Type : {$memRows['type']}<br>
                                Sub-Type : {$memRows['sale_type']}
                                </div>
                                </a>";
                echo '</div>';
              } else {
                echo "<div class='list'>";
                echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

                if (!empty($memRows['registration_number'])) {
                  echo " <b>({$memRows['registration_number']})</b> | ";
                }

                echo "<br>
                                <div style='float:left; font-size: small;'>
                                Product : {$memRows['name']} | <b>{$memRows['engine_no']}</b> | <b>{$memRows['frame_no']}</b><br>
                                Booked Date : " .
                  date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
                  ' | Expire Date : ' .
                  date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
                  "<br>
                                Address : {$memRows['address']}
                                </div>

                                <div style='float:right; font-size: small; text-align: end;'>
                                Status : <b>{$memRows['status']}</b><br>
                                Type : {$memRows['type']}<br>
                                Sub-Type : {$memRows['sale_type']}
                                </div>
                                </a>";
                echo '</div>';
              }
            }
          }
        }
      }
    } else {
      $memQuery =
        "SELECT mem.id, mem.fullname, mem.id_no, mem.address, mem.status, mem.type, mem.sale_type, mem.booked_date, mem.booking_expire_date, pro.name, pro.engine_no, pro.frame_no, pro.registration_number,
            modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, CONCAT('CUS-', LPAD(mem.id, 6, 0)) as customerCode
            FROM members as mem
            LEFT JOIN member_products as mempro on mem.id=mempro.member_id
            LEFT JOIN products as pro on mempro.product_id=pro.id
            LEFT JOIN models as modl on mem.model_id = modl.model_id
            WHERE CONCAT('CUS-', LPAD(mem.id, 6, 0)) LIKE '%" .
        $id .
        "%' OR
            mem.fullname LIKE '%" .
        $id .
        "%' OR
            mem.contact_no LIKE '%" .
        $id .
        "%' OR
            mem.id_no LIKE '%" .
        $id .
        "%'
            ORDER BY mem.id DESC
            LIMIT 5";

      $memSql = $db->prepare($memQuery);
      $memSql->execute();
      $memCount = $memSql->rowCount();

      if ($memCount > 0) {
        $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($memRows as $memRows) {
          if (empty($memRows['member_product_id'])) {
            echo "<div class='list'>";
            echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

            if (!empty($memRows['registration_number'])) {
              echo " <b>({$memRows['registration_number']})</b> | ";
            }

            echo "<br>
                        <div style='float:left; font-size: small;'>
                        Product : {$memRows['model_name']} | {$memRows['model_name']} | * NO PRODUCT ASSIGNED YET *<br>
                        Booked Date : " .
              date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
              ' | Expire Date : ' .
              date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
              "<br>
                        Address : {$memRows['address']}
                        </div>

                        <div style='float:right; font-size: small; text-align: end;'>
                        Status : <b>{$memRows['status']}</b><br>
                        Type : {$memRows['type']}<br>
                        Sub-Type : {$memRows['sale_type']}
                        </div>
                        </a>";
            echo '</div>';
          } else {
            echo "<div class='list'>";
            echo "<a style='font-size: large;' href='" . $siteurl . 'customer/' . $memRows['id'] . "'>{$memRows['customerCode']} | {$memRows['fullname']} <b>({$memRows['id_no']})</b>";

            if (!empty($memRows['registration_number'])) {
              echo " <b>({$memRows['registration_number']})</b> | ";
            }

            echo "<br>
                        <div style='float:left; font-size: small;'>
                        Product : {$memRows['name']} | <b>{$memRows['engine_no']}</b> | <b>{$memRows['frame_no']}</b><br>
                        Booked Date : " .
              date('Y-m-d H:i:s', strtotime($memRows['booked_date'])) .
              ' | Expire Date : ' .
              date('Y-m-d', strtotime($memRows['booking_expire_date'])) .
              "<br>
                        Address : {$memRows['address']}
                        </div>

                        <div style='float:right; font-size: small; text-align: end;'>
                        Status : <b>{$memRows['status']}</b><br>
                        Type : {$memRows['type']}<br>
                        Sub-Type : {$memRows['sale_type']}
                        </div>
                        </a>";
            echo '</div>';
          }
        }
      } else {
        echo "<div class='list'>";
        echo "{$id} : No records found in system...!";
        echo '</div>';
      }
    }
  } catch (PDOException $e) {
    echo "<div class='alert-box'>" . $e . '</div>';
  }
}

if ($type == 'promotionbyId') {
  try {
    $promoQuery = 'SELECT * FROM promotions WHERE promotion_id=:promotion_id LIMIT 1';
    $promoSql = $db->prepare($promoQuery);
    $promoSql->execute([':promotion_id' => $id]);

    while ($promoRows = $promoSql->fetchAll(PDO::FETCH_ASSOC)) { ?>
            <tr>
                <td><?php echo $rows['discount']; ?></td>
            </tr>
<?php }
  } catch (PDOException $e) {
    echo "<div class='alert-box'>" . $e . '</div>';
  }
}
if ($type == 'search') {
  echo 'TEST';

  if (preg_match('/product:/', $id)) {
    $iid = str_replace('product:', '', $id);
    $sql =
      "SELECT *
		        FROM products
		        WHERE engine_no LIKE '%" .
      $iid .
      "%' OR
		        frame_no LIKE '%" .
      $iid .
      "%' OR
		        name LIKE '%" .
      $iid .
      "%' OR
		        color LIKE '%" .
      $iid .
      "%' OR
		        registration_number LIKE '%" .
      $iid .
      "%'";

    $q = $db->prepare($sql);
    $q->execute();
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    $rowCount = $q->rowCount();
    if ($rowCount == 0) {
      echo "<div class='alert-box alert'>Sorry Product Not Found</div>";
    } else {
      foreach ($rows as $rows) {
        $stat = $rows['status'];
        $Msg = '';
        if ($stat == '0') {
          $Msg = 'Open';
        }
        if ($stat == '1') {
          $Msg = 'Installment';
        }
        if ($stat == '2') {
          $Msg = "Cash <a href='" . $siteurl . 'customer/' . $rows['user'] . "'>View</a>";
        }
        echo "<div class='list'>";
        echo '<a>' . $rows['name'] . ' (' . $rows['engine_no'] . ')</a>';

        $query = "SELECT * FROM installments WHERE product_id='" . $rows['id'] . "' LIMIT 1";
        $qq = $db->prepare($query);
        $qq->execute();
        $row = $qq->fetchAll(PDO::FETCH_ASSOC);
        $rowCount = $qq->rowCount();
        if ($rowCount == 0) {
        } else {
          foreach ($row as $row) {
            echo "<br><a href='" . $siteurl . 'customer/' . $row['user'] . "'>View Customer</a>";
          }
        }
        echo "<span class='right alert label'>";
        echo $Msg;
        echo '</span>';
        echo '</div>';
      }
    }
  }

  if (preg_match('/available:/', $id)) {
    $iid = str_replace('available:', '', $id);

    $sql = "SELECT * FROM products WHERE status='0' AND name LIKE '%" . $iid . "%'";
    $q = $db->prepare($sql);
    $q->execute();
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    $rowCount = $q->rowCount();
    if ($rowCount == 0) {
      echo "<div class='alert-box alert'>Sorry Product Not Found</div>";
    } else {
      foreach ($rows as $rows) {
        echo "<div class='list'>";
        echo '<a>' . $rows['name'] . ' (' . $rows['engine_no'] . ')</a>';
        echo "<span class='right alert label'>Available";
        echo '<span>';
        echo '</div>';
      }
    }
  } else {
    try {
      //   $sql = "SELECT mem.id, mem.fullname, mem.type, pro.engine_no, pro.registration_number
      //   FROM members as mem
      //   JOIN products as pro ON mem.product = pro.id
      //   WHERE mem.agent_id='".$_SESSION['agent_id']."' AND
      //   mem.fullname LIKE '%".$id."%' OR
      //   mem.contact_no LIKE '%".$id."%' OR
      //   mem.id_no LIKE '%".$id."%' OR
      //   mem.type LIKE '%".$id."%' OR
      //   pro.engine_no LIKE '%".$id."%' OR
      //   pro.registration_number LIKE '%".$id."%'";

      $sql =
        "SELECT mem.id, mem.id_no, mem.fullname, mem.type, pro.engine_no, pro.registration_number, pro.name
			    FROM members as mem
			    JOIN products as pro ON mem.product = pro.id
			    WHERE
			    mem.fullname LIKE '%" .
        $id .
        "%' OR
			    mem.contact_no LIKE '%" .
        $id .
        "%' OR
			    mem.id_no LIKE '%" .
        $id .
        "%' OR
			    pro.engine_no LIKE '%" .
        $id .
        "%' OR
			    pro.registration_number LIKE '%" .
        $id .
        "%'";

      $q = $db->prepare($sql);
      $q->execute();
      $rows = $q->rowCount();
      $row = $q->fetchAll(PDO::FETCH_ASSOC);
      if ($rows == 0) {
        echo "<div class='alert-box'>Sorry Customer Not Found</div>";
      } else {
        foreach ($row as $row) {
          echo "<div class='list'>";
          echo "<a href='" . $siteurl . 'customer/' . $row['id'] . "'>{$row['fullname']} ({$row['id_no']})</a>";
          echo "<span> | {$row['name']} | {$row['engine_no']} | {$row['registration_number']}</span>";
          echo "<span class='right alert label'>" . $row['status'] . '|' . $row['type'] . '<span>';
          echo '</div>';
        }
      }
    } catch (PDOException $e) {
      echo "<div class='alert-box'>" . $e . '</div>';
    }
  }
}

if ($type == 'customer') {
  try {
    $memQuery = 'SELECT * FROM members WHERE id=:id';
    $memSql = $db->prepare($memQuery);
    $memSql->execute([':id' => $id]);
    $memRows = $memSql->rowCount();

    if ($memRows == 0) {
      echo "<div class='alert-box alert'>Sorry Customer Not Found</div>";
    } else {
      $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($memRows as $memRows) {
        echo "<div class='large-12 columns'>";
        echo '<h4>CUSTOMER DETAILS</h4>';
        echo "<table class='large-12 columns'>";
        echo '<thead>';
        echo '<tr>';
        echo '<td>Name:</td>';
        echo '<td>ID Card #:</td>';
        echo '<td>Contact #:</td>';
        echo '<td>Address:</td>';
        echo '</tr>';
        echo '</thead>';
        echo '<tr>';
        echo '<td>' . $memRows['fullname'] . '</td>';
        echo '<td>' . $memRows['id_no'] . '</td>';
        echo '<td>' . $memRows['contact_no'] . '</td>';
        echo '<td>' . $memRows['address'] . '</td>';
        echo '</tr>';
        echo '</table>';

        $instQuery = 'SELECT * FROM installments WHERE user=:user';
        $instSql = $db->prepare($instQuery);
        $instSql->execute([':user' => $memRows['id']]);
        $instRows = $instSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($instRows as $instRows) {
          echo '<table>';
          echo '<h4>INSTALLMENT DETAILS</h4>';
          echo "<thead>
					<tr>
                    <td>Booked Date:</td>
					<td>Start Date:</td>
					<td>Product:</td>
					<td>Duration:</td>
					<td>Monthy:</td>
					<td>Balance:</td>
					<td>Due Date:</td>
					</tr>
					</thead>";

          $d1 = new DateTime($instRows['date']);
          $d2 = new DateTime();
          $d3 = $d1->diff($d2);
          $d4 = $d3->y * 12 + $d3->m;

          if ($d4 > $instRows['duration']) {
            echo "<div class='alert-box alert'>This installment is " . $d4 . ' Months (Expired)</div>';
          } else {
            echo "<div class='alert-box success'>This installment is " . $d4 . ' Months Old</div>';
          }

          $proQuery = 'SELECT * FROM products WHERE id=:product LIMIT 1';
          $proSql = $db->prepare($proQuery);
          $proSql->execute([':product' => $instRows['product_id']]);
          $proRows = $proSql->fetchAll(PDO::FETCH_ASSOC);

          echo '<tr>';
          echo '<td>' . $memRows['booked_date'] . '</td>';
          echo '<td>' . $instRows['date'] . '</td>';
          foreach ($proRows as $proRows) {
            echo '<td>' . $proRows['name'] . ' (' . $proRows['engine_no'] . ')</td>';
          }
          echo '<td>' . $instRows['duration'] . ' Months</td>';
          echo '<td>' . number_format($instRows['monthly_payment'], 2) . '</td>';
          echo '<td>' . number_format($instRows['balance'], 2) . '</td>';
          echo '<td>' . $instRows['next_due_date'] . '</td>';
          echo '</tr>';
          echo '</table>';
        }
      }
    }
  } catch (PDOException $e) {
    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
  }
}
//@end customers

// @end payments

if ($type == 'product') {
  $sql = 'SELECT * FROM products WHERE id=:id LIMIT 1';
  $q = $db->prepare($sql);
  $q->execute([
    ':id' => $id,
  ]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $row) {
    echo "<table class='large-12 columns'>";
    echo '<thead>';
    echo '<tr>';
    echo '<td>Name:</td>';
    echo '<td>Engine Number</td>';
    echo '<td>Color:</td>';
    echo '<td>Chasis Number</td>';
    echo '<td>Sale Price</td>';
    echo '<td>Registration No:</td>';
    echo '</tr>';
    echo '</thead>';

    echo '<tr>';
    echo '<td>' . $row['name'] . '</td>';
    echo '<td>' . $row['engine_no'] . '</td>';
    echo '<td>' . $row['color'] . '</td>';
    echo '<td>' . $row['frame_no'] . '</td>';
    echo '<td>' . $row['sale_price'] . '</td>';
    echo '<td>' . $row['registration_number'] . '</td>';
    echo '</tr>';
    echo '</table>';
  }
}
if ($type == 'product_json') {
  $sql = 'SELECT * FROM products WHERE id=:id LIMIT 1';
  $q = $db->prepare($sql);
  $q->execute([':id' => $id]);
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode($rows);
  // echo '{"product":' . json_encode($var) . '}';
}
if ($type == 'check') {
  echo '<b>Products</b>';
  $sql = "SELECT * FROM members WHERE type='cash'";
  $q = $db->prepare($sql);
  $q->execute();
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $rows) {
    $sql2 = "SELECT * FROM products WHERE user='" . $rows['id'] . "' LIMIT 1";
    $qq = $db->prepare($sql2);
    $qq->execute();
    $rowCount = $qq->rowCount();
    if ($rowCount == 0) {
      echo '<h3>' . $rows['id'] . '</h3>';
    }
    $row = $qq->fetchAll(PDO::FETCH_ASSOC);
    foreach ($row as $row) {
      echo '' . $row['status'] . ' <br>' . $row['id'] . '<br>';

      $sql3 = "SELECT * FROM payments WHERE type='cash' AND product='" . $row['id'] . "'";
      $qqq = $db->prepare($sql3);
      $qqq->execute();
      $rows1 = $qqq->rowCount();
      if ($rows1 == 0) {
        echo '<h2>' . $row['id'] . '</h2>';
      }
    }
  }
}
if ($type == 'sms') {
  include 'nexmo/NexmoMessage.php';

  $sql = 'SELECT * FROM members GROUP by contact_no ORDER by id DESC';
  $q = $db->prepare($sql);
  $q->execute();
  $rows = $q->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $row) {
    $contact = $row['contact_no'];
    $length = strlen($contact);
    if ($length == 7) {
      // Step 1: Declare new NexmoMessage.
      $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
      $msg = urldecode('Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344');

      //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

      // Step 2: Use sendText( $to, $from, $message ) method to send a message.
      $info = $nexmo_sms->sendText('+960' . $contact . '', 'Litus', $msg);

      // Step 3: Display an overview of the message
      echo $nexmo_sms->displayOverview($info);
    } else {
      echo 'Error';
    }
  }

  $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
  $msg = urldecode('Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344');

  //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

  // Step 2: Use sendText( $to, $from, $message ) method to send a message.
  $info = $nexmo_sms->sendText('+9607935859', 'Litus', $msg);

  // Step 3: Display an overview of the message
  echo $nexmo_sms->displayOverview($info);

  $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
  $msg = urldecode('Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344');

  //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

  // Step 2: Use sendText( $to, $from, $message ) method to send a message.
  $info = $nexmo_sms->sendText('+9609988556', 'Litus', $msg);

  // Step 3: Display an overview of the message
  echo $nexmo_sms->displayOverview($info);

  $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
  $msg = urldecode('Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344');

  //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

  // Step 2: Use sendText( $to, $from, $message ) method to send a message.
  $info = $nexmo_sms->sendText('+9609988556', 'Litus', $msg);

  // Step 3: Display an overview of the message
  echo $nexmo_sms->displayOverview($info);

  $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
  $msg = urldecode('Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344');

  //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

  // Step 2: Use sendText( $to, $from, $message ) method to send a message.
  $info = $nexmo_sms->sendText('+9607781514', 'Litus', $msg);

  // Step 3: Display an overview of the message
  echo $nexmo_sms->displayOverview($info);

  $nexmo_sms = new NexmoMessage('df96ab40', '1672536f');
  $msg = urldecode('Litus Service Center Hulhuveni! Litus Customerun nah hiley wash Polish! 01 October - 31October aa dheytherey cycle hifain Vadaigannavaa!%0ALitus Service Center%0AHadheebee Magu%0AFor more info: 7788344');

  //$msg = urldecode("Dear ".$row['fullname'].", your application has been approved.");

  // Step 2: Use sendText( $to, $from, $message ) method to send a message.
  $info = $nexmo_sms->sendText('+9609998518', 'Litus', $msg);

  // Step 3: Display an overview of the message
  echo $nexmo_sms->displayOverview($info);
}

if ($type == 'viewPayments') {
  $memPayQuery = "SELECT CONCAT('R-', payM.id) as 'receiptNumber', pay.*, staff.fullname as staffName
	FROM payments as pay
	LEFT JOIN payment_master as payM on pay.payment_master_id = payM.id
	LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
	WHERE pay.user=:member_id AND pay.type IN ('first','installment','final','fine','cash','bookingfee','refund','additionaladvance')
	ORDER by pay.payment_date ASC";
  $memPaySql = $db->prepare($memPayQuery);
  $memPaySql->execute([':member_id' => $id]);
  $memPayCount = $memPaySql->rowCount();

  $memPayRows = $memPaySql->fetchAll(PDO::FETCH_ASSOC);
  echo "<h5>PAYMENT DETAILS ({$memPayCount})</h5>";

  echo "<table class='large-12 columns' style='white-space: nowrap; width:100%;' id='payment'>";
  echo '<thead><tr>';
  echo '<td>#:</td>';
  echo '<td>Date:</td>';
  echo '<td>Type</td>';
  echo '<td>Mode</td>';
  echo '<td>Month</td>';
  echo '<td>Ref.:</td>';
  echo '<td>Ref. Date:</td>';
  echo '<td>Taken By:</td>';
  echo '<td>Amount:</td>';
  echo '<td>Balance:</td>';
  echo '</tr></thead><tbody>';

  foreach ($memPayRows as $memPayRows) {
    echo '<tr>';
    echo '<td>' . $memPayRows['receiptNumber'] . '</td>';
    echo '<td>' . date('d M, Y H:i:s', strtotime($memPayRows['payment_date'])) . '</td>';
    echo '<td>' . $memPayRows['type'] . '</td>';
    echo '<td>' . $memPayRows['method'] . '</td>';

    if ($memPayRows['payment_of'] != null || $memPayRows['payment_of'] != '') {
      echo '<td>' . date('M, Y', strtotime($memPayRows['payment_of'])) . '</td>';
    } else {
      echo '<td></td>';
    }

    if ($memPayRows['method'] == 'banktransfer' || $memPayRows['method'] == 'cheque' || $memPayRows['method'] == 'corporate') {
      echo "<td style='text-align:right;'>" . $memPayRows['referenceNumber'] . '</td>';
      echo '<td>' . date('d M, Y', strtotime($memPayRows['referenceDate'])) . '</td>';
      echo '<td>' . $memPayRows['staffName'] . '</td>';
      echo "<td style='text-align:right;'>" . number_format($memPayRows['amount'], 2) . '</td>';
      echo "<td style='text-align:right;'>" . number_format($memPayRows['balance'], 2) . '</td>';
    } else {
      echo '<td></td>';
      echo '<td></td>';
      echo '<td>' . $memPayRows['staffName'] . '</td>';
      echo "<td style='text-align:right;'>" . number_format($memPayRows['amount'], 2) . '</td>';
      echo "<td style='text-align:right;'>" . number_format($memPayRows['balance'], 2) . '</td>';
    }
    echo '</tr>';
  }

  echo "</tbody>
    <tfoot>
    <tr>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th style='text-align: right;'></th>
    <th style='text-align: right;'></th>
    </tr>
    </tfoot>";
  echo '</table>';
  echo '<hr>';

  //------------------ OTHER PAYMENT DETAILS ------------------ //
  $memPayOtherQuery = "SELECT CONCAT('R-', payM.id) as 'receiptNumber', pay.*, staff.fullname as staffName
	FROM payments as pay
	LEFT JOIN payment_master as payM on pay.payment_master_id = payM.id
	LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
	WHERE pay.user=:member_id AND pay.type IN ('zonechange','parkingviolation','latefine','towcharge', 'courtcharge', 'ownershipchange')
	ORDER BY pay.payment_date ASC";
  $memPayOtherSql = $db->prepare($memPayOtherQuery);
  $memPayOtherSql->execute([':member_id' => $id]);
  $memPayOtherCount = $memPayOtherSql->rowCount();

  if ($memPayOtherCount > 0) {
    $memPayOtherRows = $memPayOtherSql->fetchAll(PDO::FETCH_ASSOC);
    echo "<h5>OTHER PAYMENT DETAILS ({$memPayOtherCount})</h5>";

    echo "<table class='large-12 columns' style='white-space: nowrap; width:100%;' id='payment_other'>";
    echo '<thead><tr>';
    echo '<td>#:</td>';
    echo '<td>Date:</td>';
    echo '<td>Type</td>';
    echo '<td>Mode</td>';
    echo '<td>Ref.:</td>';
    echo '<td>Ref. Date:</td>';
    echo '<td>Taken By:</td>';
    echo '<td>Amount:</td>';
    echo '<td>Balance:</td>';
    echo "<td style='text-align: end;'>Reciept</td>";
    echo '</tr></thead><tbody>';

    foreach ($memPayOtherRows as $memPayOtherRows) {
      echo '<tr>';
      echo '<td>' . $memPayOtherRows['receiptNumber'] . '</td>';
      echo '<td>' . date('d M, Y H:i:s', strtotime($memPayOtherRows['payment_date'])) . '</td>';
      echo '<td>' . $memPayOtherRows['type'] . '</td>';
      echo '<td>' . $memPayOtherRows['method'] . '</td>';

      if ($memPayOtherRows['method'] == 'banktransfer' || $memPayOtherRows['method'] == 'cheque' || $memPayOtherRows['method'] == 'corporate') {
        echo "<td style='text-align:right;'>" . $memPayOtherRows['referenceNumber'] . '</td>';
        echo '<td>' . date('d M, Y', strtotime($memPayOtherRows['referenceDate'])) . '</td>';

        echo '<td>' . $memPayOtherRows['staffName'] . '</td>';

        echo "<td style='text-align:right;'>" . number_format($memPayOtherRows['amount'], 2) . '</td>';
        echo "<td style='text-align:right;'>" . number_format($memPayOtherRows['balance'], 2) . '</td>';

        echo "<td style='text-align: end;'>
                <a target='_blank' href='" .
          $siteurl .
          'print_reciept/' .
          $memPayOtherRows['id'] .
          "' class='label radius alert'><i class='fa fa-print' aria-hidden='true'></i></a>
                </td>";
      } else {
        echo '<td></td>';
        echo '<td></td>';
        echo '<td>' . $memPayOtherRows['staffName'] . '</td>';

        echo "<td style='text-align:right;'>" . number_format($memPayOtherRows['amount'], 2) . '</td>';
        echo "<td style='text-align:right;'>" . number_format($memPayOtherRows['balance'], 2) . '</td>';

        echo "<td style='text-align: end;'>
                <a target='_blank' href='" .
          $siteurl .
          'print_reciept/' .
          $memPayOtherRows['id'] .
          "' class='label radius alert'><i class='fa fa-print' aria-hidden='true'></i></a>
                </td>";
      }
      echo '</tr>';
    }
    echo "</tbody>
        <tfoot>
        <tr>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th style='text-align: right;'></th>
        <th style='text-align: right;'></th>
        <th></th>
        </tr>
        </tfoot>";
    echo '</table>';
  }
}

if ($type == 'viewMasterPayments') {
  $payMasterQuery = "SELECT pay.*, staff.fullname as staffName
	FROM payment_master as pay
	LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
	WHERE pay.user=:member_id AND pay.type='normal'
	ORDER by pay.payment_date ASC";

  $payMasterSql = $db->prepare($payMasterQuery);
  $payMasterSql->execute([':member_id' => $id]);
  $payMasterCount = $payMasterSql->rowCount();
  $payMasterRows = $payMasterSql->fetchAll(PDO::FETCH_ASSOC);

  echo "<h5>PAYMENT DETAILS - MASTER ({$payMasterCount})</h5>";
  echo "<table class='large-12 columns' style='white-space: nowrap; width:100%;' id='payment_master'>";
  echo '<thead><tr>';
  echo '<td>#:</td>';
  echo '<td>Date:</td>';
  echo '<td>Mode:</td>';
  echo '<td>Ref.:</td>';
  echo '<td>Ref. Date:</td>';
  echo '<td>Taken By:</td>';
  echo '<td>Is Settled?:</td>';
  echo '<td>Is Verified?:</td>';
  echo '<td>Is First?:</td>';
  echo '<td>Amount:</td>';
  echo '<td>Payment Dis.:</td>';
  echo '<td>Balance:</td>';

  echo "<td style='text-align: end;'>Reciept</td>";
  echo '</tr></thead><tbody>';

  $rowCount = 1;
  foreach ($payMasterRows as $payMasterRows) {
    echo '<tr>';
    echo '<td>R-' . $payMasterRows['id'] . '</td>';
    echo '<td>' . date('d M, Y H:i:s', strtotime($payMasterRows['payment_date'])) . '</td>';

    echo '<td>';
    $methodNames = [
      'card' => 'Card',
      'cash' => 'Cash',
      'cheque' => 'Cheque',
      'banktransfer' => 'Bank Transfer',
      'corporate' => 'Corporate',
      'exchange' => 'Exchange',
      'additionaladvance' => 'Ad. Advance',
    ];
    echo $methodNames[$payMasterRows['method']] ?? 'Pr. Change';
    echo '</td>';

    if ($payMasterRows['method'] == 'banktransfer' || $payMasterRows['method'] == 'cheque' || $payMasterRows['method'] == 'corporate') {
      echo "<td style='text-align:right;'>" . $payMasterRows['referenceNumber'] . '</td>';
      echo '<td>' . date('d M, Y', strtotime($payMasterRows['referenceDate'])) . '</td>';
    } else {
      echo '<td>-</td>';
      echo '<td>-</td>';
    }
    echo '<td>' . $payMasterRows['staffName'] . '</td>';

    echo '<td>';
    if ($payMasterRows['isSettled'] == true) {
      echo "<i class='fa fa-check' aria-hidden='true' style='color:green;'></i>";
    } else {
      echo "<i class='fa fa-times' aria-hidden='true' style='color:red;'></i>";
    }
    echo '</td>';

    echo '<td>';
    if ($payMasterRows['isVerified'] == 'yes') {
      echo "<i class='fa fa-check' aria-hidden='true' style='color:green;'></i>";
    } else {
      echo "<i class='fa fa-times' aria-hidden='true' style='color:red;'></i>";
    }
    echo '</td>';

    echo '<td>';
    if ($payMasterRows['isFirstPay']) {
      echo 'Advance';
    } else {
      echo 'Installment';
    }
    echo '</td>';

    echo "<td style='text-align:right;'>" . number_format($payMasterRows['amount'], 2) . '</td>';
    echo "<td style='text-align:right;'>" . number_format($payMasterRows['max_discount'], 2) . '</td>';
    echo "<td style='text-align:right;'>" . number_format($payMasterRows['balance'], 2) . '</td>';

    echo "<td style='text-align: end;'>";
    $userIsRoot = preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']);
    $canEditDelete = $userIsRoot && $payMasterCount == $rowCount;

    // If method supports slip viewing
    if (in_array($payMasterRows['method'], ['banktransfer', 'cheque', 'corporate'])) {
      echo "<a href='{$siteurl}api.php?type=viewSlip&id={$payMasterRows['id']}' class='label radius success payments'>
        <i class='fa fa-eye' aria-hidden='true'></i>
      </a> ";
    }

    echo "<a href='{$siteurl}print_reciept_master/{$payMasterRows['id']}' class='label radius alert'>
        <i class='fa fa-print' aria-hidden='true'></i>
      </a>";

    // ✅ Determine correct edit page
    $editPage = $payMasterRows['isFirstPay'] == true ? 'edit_booking_pay' : 'edit_installment_pay';

    // Show Edit + Delete only if user has permission
    if ($canEditDelete) {
      echo " <a href='{$siteurl}{$editPage}/{$payMasterRows['id']}' class='label radius warning'>
        <i class='fa fa-edit' aria-hidden='true'></i>
      </a>
      <a href='{$siteurl}delete_reciept_master/{$payMasterRows['id']}' class='label radius alert'>
        <i class='fa fa-trash' aria-hidden='true'></i>
      </a>";
    }

    echo '</td>';
    echo '</tr>';
    $rowCount += 1;
  }

  echo "</tbody>
    <tfoot>
    <tr>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th></th>
    <th style='text-align: right;'></th>
    <th style='text-align: right;'></th>
    <th style='text-align: right;'></th>
    <th></th>
    <th></th>
    </tr>
    </tfoot>";
  echo '</table>';
  echo '<hr>';

  //------------------ OTHER PAYMENT DETAILS - MASTER ------------------ //
  $payMasterOtherQuery = "SELECT pay.*, staff.fullname as staffName
    FROM payment_master as pay
    LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
    WHERE pay.user=:member_id AND pay.type='other'
    ORDER by pay.payment_date ASC";

  $payMasterOtherSql = $db->prepare($payMasterOtherQuery);
  $payMasterOtherSql->execute([':member_id' => $id]);
  $payMasterOtherCount = $payMasterOtherSql->rowCount();

  if ($payMasterOtherCount > 0) {
    $payMasterOtherRows = $payMasterOtherSql->fetchAll(PDO::FETCH_ASSOC);

    echo "<h5>OTHER PAYMENT DETAILS - MASTER ({$payMasterOtherCount})</h5>";
    echo "<table class='large-12 columns' style='white-space: nowrap; width:100%;' id='payment_master_other'>";
    echo '<thead><tr>';
    echo '<td>#:</td>';
    echo '<td>Date:</td>';
    echo '<td>Mode:</td>';

    echo '<td>Ref.:</td>';
    echo '<td>Ref. Date:</td>';
    echo '<td>Taken By:</td>';
    echo '<td>Is Verified:</td>';

    echo '<td>Amount:</td>';
    echo '<td>Payment Dis.:</td>';
    echo '<td>Balance:</td>';

    echo "<td style='text-align: end;'>Reciept</td>";
    echo '</tr></thead><tbody>';

    $rowOtherCount = 1;
    foreach ($payMasterOtherRows as $payMasterOtherRows) {
      echo '<tr>';

      echo '<td>R-' . $payMasterOtherRows['id'] . '</td>';
      echo '<td>' . date('d M, Y H:i:s', strtotime($payMasterOtherRows['payment_date'])) . '</td>';

      echo '<td>';
      if ($payMasterOtherRows['method'] == 'card') {
        echo 'Card';
      } elseif ($payMasterOtherRows['method'] == 'cash') {
        echo 'Cash';
      } elseif ($payMasterOtherRows['method'] == 'cheque') {
        echo 'Cheque';
      } elseif ($payMasterOtherRows['method'] == 'banktransfer') {
        echo 'Bank Transfer';
      } elseif ($payMasterOtherRows['method'] == 'corporate') {
        echo 'Corporate';
      } elseif ($payMasterOtherRows['method'] == 'exchange') {
        echo 'Exchange';
      } elseif ($payMasterOtherRows['method'] == 'additionaladvance') {
        echo 'Ad. Advance';
      } else {
        echo 'Pr. Change';
      }
      echo '</td>';

      if ($payMasterOtherRows['method'] == 'banktransfer' || $payMasterOtherRows['method'] == 'cheque' || $payMasterOtherRows['method'] == 'corporate') {
        echo "<td style='text-align:right;'>" . $payMasterOtherRows['referenceNumber'] . '</td>';
        echo '<td>' . date('d M, Y', strtotime($payMasterOtherRows['referenceDate'])) . '</td>';
      } else {
        echo '<td>-</td>';
        echo '<td>-</td>';
      }
      echo '<td>' . $payMasterOtherRows['staffName'] . '</td>';

      echo '<td>';
      if ($payMasterOtherRows['isVerified'] == 'yes') {
        echo "<i class='fa fa-check' aria-hidden='true' style='color:green;'></i>";
      } else {
        echo "<i class='fa fa-times' aria-hidden='true' style='color:red;'></i>";
      }
      echo '</td>';

      echo "<td style='text-align:right;'>" . number_format($payMasterOtherRows['amount'], 2) . '</td>';
      echo "<td style='text-align:right;'>" . number_format($payMasterOtherRows['max_discount'], 2) . '</td>';
      echo "<td style='text-align:right;'>" . number_format($payMasterOtherRows['balance'], 2) . '</td>';

      echo "<td style='text-align: end;'>";

      if ((preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level'])) && $payMasterCount == $rowCount) {
        if ($payMasterOtherRows['method'] == 'banktransfer' || $payMasterOtherRows['method'] == 'cheque' || $payMasterOtherRows['method'] == 'corporate') {
          echo "<a href='" . $siteurl . 'api.php?type=viewSlip&id=' . $payMasterOtherRows['id'] . "' class='label radius success payments'><i class='fa fa-eye' aria-hidden='true'></i></a> ";

          if ($payMasterOtherRows['needDiscountApproval'] == true) {
            if ($payMasterOtherRows['isDiscountApproved'] == 'yes') {
              echo "<a href='" .
                $siteurl .
                'print_reciept_master/' .
                $payMasterOtherRows['id'] .
                "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>
                  <a href='" .
                $siteurl .
                'edit_booking_pay/' .
                $payMasterRows['id'] .
                "' class='label radius warning'><i class='fa fa-edit' aria-hidden='true' target='_blank'></i></a>
                            <a href='" .
                $siteurl .
                'delete_reciept_master/' .
                $payMasterOtherRows['id'] .
                "' class='label radius alert'><i class='fa fa-trash' aria-hidden='true' target='_blank'></i></a>";
            }
          } else {
            echo "<a href='" .
              $siteurl .
              'print_reciept_master/' .
              $payMasterOtherRows['id'] .
              "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>
                <a href='" .
              $siteurl .
              'edit_booking_pay/' .
              $payMasterRows['id'] .
              "' class='label radius warning'><i class='fa fa-edit' aria-hidden='true' target='_blank'></i></a>
                        <a href='" .
              $siteurl .
              'delete_reciept_master/' .
              $payMasterOtherRows['id'] .
              "' class='label radius alert'><i class='fa fa-trash' aria-hidden='true' target='_blank'></i></a>";
          }
        } else {
          if ($payMasterOtherRows['needDiscountApproval'] == true) {
            if ($payMasterOtherRows['isDiscountApproved'] == 'yes') {
              echo "<a href='" .
                $siteurl .
                'print_reciept_master/' .
                $payMasterOtherRows['id'] .
                "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>
                  <a href='" .
                $siteurl .
                'edit_booking_pay/' .
                $payMasterRows['id'] .
                "' class='label radius warning'><i class='fa fa-edit' aria-hidden='true' target='_blank'></i></a>
                            <a href='" .
                $siteurl .
                'delete_reciept_master/' .
                $payMasterOtherRows['id'] .
                "' class='label radius alert'><i class='fa fa-trash' aria-hidden='true' target='_blank'></i></a>";
            }
          } else {
            echo "<a href='" .
              $siteurl .
              'print_reciept_master/' .
              $payMasterOtherRows['id'] .
              "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>
                        <a href='" .
              $siteurl .
              'delete_reciept_master/' .
              $payMasterOtherRows['id'] .
              "' class='label radius alert'><i class='fa fa-trash' aria-hidden='true' target='_blank'></i></a>";
          }
        }
      } else {
        if ($payMasterOtherRows['method'] == 'banktransfer' || $payMasterOtherRows['method'] == 'cheque' || $payMasterOtherRows['method'] == 'corporate') {
          echo "<a href='" . $siteurl . 'api.php?type=viewSlip&id=' . $payMasterOtherRows['id'] . "' class='label radius success payments'><i class='fa fa-eye' aria-hidden='true'></i></a> ";

          if ($payMasterOtherRows['needDiscountApproval'] == true) {
            if ($payMasterOtherRows['isDiscountApproved'] == 'yes') {
              echo "<a href='" .
                $siteurl .
                'print_reciept_master/' .
                $payMasterOtherRows['id'] .
                "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>
                            <a href='" .
                $siteurl .
                'delete_reciept_master/' .
                $payMasterOtherRows['id'] .
                "' class='label radius alert'><i class='fa fa-trash' aria-hidden='true' target='_blank'></i></a>";
            }
          } else {
            echo "<a href='" .
              $siteurl .
              'print_reciept_master/' .
              $payMasterOtherRows['id'] .
              "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>
                        <a href='" .
              $siteurl .
              'delete_reciept_master/' .
              $payMasterOtherRows['id'] .
              "' class='label radius alert'><i class='fa fa-trash' aria-hidden='true' target='_blank'></i></a>";
          }
        } else {
          if ($payMasterOtherRows['needDiscountApproval'] == true) {
            if ($payMasterOtherRows['isDiscountApproved'] == 'yes') {
              echo "<a href='" . $siteurl . 'print_reciept_master/' . $payMasterOtherRows['id'] . "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>";
            }
          } else {
            echo "<a href='" . $siteurl . 'print_reciept_master/' . $payMasterOtherRows['id'] . "' class='label radius alert'><i class='fa fa-print' aria-hidden='true' target='_blank'></i></a>";
          }
        }
      }
      echo '</td>';

      echo '</tr>';
      $rowOtherCount += 1;
    }

    echo "</tbody>
        <tfoot>
        <tr>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th></th>
        <th style='text-align: right;'></th>
        <th style='text-align: right;'></th>
        <th style='text-align: right;'></th>
        <th></th>
        </tr>
        </tfoot>";
    echo '</table>';
  }
}

if ($type == 'viewSlip') {
  echo "<div class='large-12 columns' style='height: 700px; width:500px'>";

  $payQuery = 'SELECT * FROM payment_master WHERE id=:payment_id LIMIT 1';
  $paySql = $db->prepare($payQuery);
  $paySql->execute([':payment_id' => $id]);
  $payCount = $paySql->rowCount();
  if ($payCount == 0) {
    echo "<div class='label alert'><h2>Sorry Payment Not Found</h2></div>";
  } else {
    $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($payRows as $payRows) {
      echo "<h4 style='text-align: center;'><i class='fa fa-motorcycle'></i>View Pay Slip - {$payRows['referenceNumber']}</h4>";
      echo '<hr>';
      // Fix: Use correct path - remove leading ./ and use siteurl for absolute path
      $slipPath = str_replace('./', '', $payRows['referencePath']);
      echo "<img style='display: block; margin-left: auto; margin-right: auto; width: 70%;' src='{$siteurl}{$slipPath}' onerror=\"this.src='{$siteurl}assets/images/no-image.png'; this.alt='Slip not found';\" />";
    }
  }
  echo '</div>';
}
?>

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
    $(document).ready(function() {


        $('*[name=next_due_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=booking_expire_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });


        $('#payment_master').DataTable({
            bDestroy: true,
            paging: false,
            searching: false,
            lengthChange: false,
            responsive: true,
            info: false,
            scrollX: false,
            ordering: false,
            lengthMenu: [
                [-1],
                ['All'],
            ],
            footerCallback: function(row, data, start, end, display) {
                var api = this.api(),
                    data;
                var amountTotal = 0;
                var discountTotal = 0;

                // converting to interger to find total
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };
                var amountTotal = api
                    .column(9)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);
                var discountTotal = api
                    .column(10)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Update footer by showing the total with the reference of the column index
                $(api.column(0).footer()).html('TOTAL PAID');
                $(api.column(9).footer()).empty().append(formatNumber(parseFloat(amountTotal).toFixed(2)));
                $(api.column(10).footer()).empty().append(formatNumber(parseFloat(discountTotal).toFixed(2)));
            },
        });

        $('#payment_master_other').DataTable({
            bDestroy: true,
            paging: false,
            searching: false,
            lengthChange: false,
            responsive: true,
            info: false,
            scrollX: false,
            ordering: false,
            lengthMenu: [
                [-1],
                ['All'],
            ],
            footerCallback: function(row, data, start, end, display) {
                var api = this.api(),
                    data;
                var amountTotal = 0;

                // converting to interger to find total
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };

                var amountTotal = api
                    .column(7)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                var discountTotal = api
                    .column(8)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Update footer by showing the total with the reference of the column index
                $(api.column(0).footer()).html('TOTAL PAID');
                $(api.column(7).footer()).empty().append(formatNumber(parseFloat(amountTotal).toFixed(2)));
                $(api.column(8).footer()).empty().append(formatNumber(parseFloat(discountTotal).toFixed(2)));
            },
        });

        $('#payment').DataTable({
            bDestroy: true,
            paging: false,
            searching: false,
            lengthChange: false,
            responsive: true,
            info: false,
            scrollX: false,
            ordering: false,
            lengthMenu: [
                [-1],
                ['All'],
            ],
            footerCallback: function(row, data, start, end, display) {
                var api = this.api(),
                    data;
                var amountTotal = 0;

                // converting to interger to find total
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };


                var amountTotal = api
                    .column(8)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Update footer by showing the total with the reference of the column index
                $(api.column(0).footer()).html('TOTAL PAID');
                $(api.column(8).footer()).empty().append(formatNumber(parseFloat(amountTotal).toFixed(2)));
            },
        });

        $('#payment_other').DataTable({
            paging: false,
            searching: false,
            lengthChange: false,
            responsive: true,
            info: false,
            scrollX: false,
            ordering: false,
            lengthMenu: [
                [-1],
                ['All'],
            ],
            footerCallback: function(row, data, start, end, display) {
                var api = this.api(),
                    data;
                var amountTotal = 0;

                // converting to interger to find total
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };


                var amountTotal = api
                    .column(8)
                    .data()
                    .reduce(function(a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                // Update footer by showing the total with the reference of the column index
                $(api.column(0).footer()).html('TOTAL PAID');
                $(api.column(8).footer()).empty().append(formatNumber(parseFloat(amountTotal).toFixed(2)));
            },
        });
    });

    function formatNumber(num) {
        return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
    }

    $("a.payments").colorbox({
        onComplete: function() {

        }
    });


    //START VALIDATION FUNCTIONS//
    function updateCustomer() {

        var id = $("#customerint").val();
        var membertype = $("#membertype").val();

        var id_no = $("#id_no").val();
        var fullname = $("#fullname").val();
        var contact_no = $("#contact_no").val();
        var address = $("#address").val();

        var alternative_id = $("#alternative_id").val();
        var alternative_name = $("#alternative_name").val();
        var alternative_contact = $("#alternative_contact").val();

        var guarantor_id = $("#guarantor_id").val();
        var guarantor_name = $("#guarantor_name").val();
        var guarantor_contact = $("#guarantor_contact").val();
        var guarantor_address = $("#guarantor_address").val();

        var zone = $("#zone").val();
        var island = $("#island").val();

        var financer_id = $("#financer_id").val();
        var status = $("#status").val();
        var booking_expire_date = $("#booking_expire_date").val();


        if (id_no == '') {
            alert('Please Enter customer ID Card #...!');
            return false;
        } else if (fullname == '') {
            alert('Please enter customer Name...!');
            return false;
        } else if (contact_no == '') {
            alert('Please enter customer contact #...!');
            return false;
        } else if (address == '') {
            alert('Please enter customer Address...!');
            return false;
        } else if (alternative_id == '') {
            alert('Please enter alternative customer ID Card #...!');
            return false;
        } else if (alternative_name == '') {
            alert('Please enter alternative customer Name...!');
            return false;
        } else if (alternative_contact == '') {
            alert('Please enter alternative customer contact #...!');
            return false;
        } else if (membertype == 'installment' && guarantor_id == '') {
            alert('Please enter guarantor ID Card #...!');
            return false;
        } else if (membertype == 'installment' && guarantor_name == '') {
            alert('Please enter guarantor Name...!');
            return false;
        } else if (membertype == 'installment' && guarantor_contact == '') {
            alert('Please enter guarantor conatct #...!');
            return false;
        } else if (membertype == 'installment' && guarantor_address == '') {
            alert('Please enter guarantor address...!');
            return false;
        } else if (zone == '') {
            alert('Please enter zone...!');
            return false;
        } else if (island == '') {
            alert('Please enter guarantor island...!');
            return false;
        } else if (financer_id != '0' && booking_expire_date == '') {
            alert('Please enter booking expire date...!');
            return false;
        } else {

            $.get("<?php echo $siteurl; ?>api.php?type=update_Customer&&id=" + id +
                "&membertype=" + membertype +
                "&id_no=" + id_no +
                "&fullname=" + fullname +
                "&contact_no=" + contact_no +
                "&address=" + address +
                "&alternative_id=" + alternative_id +
                "&alternative_name=" + alternative_name +
                "&alternative_contact=" + alternative_contact +
                "&guarantor_id=" + guarantor_id +
                "&guarantor_name=" + guarantor_name +
                "&guarantor_contact=" + guarantor_contact +
                "&guarantor_address=" + guarantor_address +
                "&zone=" + zone +
                "&island=" + island +
                "&status=" + status +
                "&financer_id=" + financer_id +
                "&booking_expire_date=" + booking_expire_date + "",
                function(data) {
                    $("#customerResult").html(data);
                });
        }
    }

    function updateReferral() {
        var id = $("#customerint").val();

        var team_name = $("#team_name").val();
        var staff_referral = $("#staff_referral").val();

        if (team_name == '') {
            alert('Please Enter Team Name...!');
            return false;
        } else if (staff_referral == '') {
            alert('Please enter Referral...!');
            return false;

        } else {
            $.get("<?php echo $siteurl; ?>api.php?type=update_referral&&id=" + id +
                "&team_name=" + team_name +
                "&staff_referral=" + staff_referral + "",
                function(data) {
                    $("#customerResult").html(data);
                });
        }
    }

    function validate_edit_sale() {

        var member_id = $("#member_id").val();
        var member_type = $("#member_type").val();
        var installmentCount = $("#installmentCount").val();

        var sale_price = $("#sale_price").val();
        var max_discount = $("#max_discount").val();
        var min_advance = $("#min_advance").val();

        var booked_date = $("#booked_date").val();
        var next_due_date = $("#next_due_date").val();
        var balance = $("#balance").val();
        var monthly_payment = $("#monthly_payment").val();
        var duration = $("#duration").val();
        var installment_duration = $("#installment_duration").val();

        if (member_type == 'cash') {
            if (booked_date == '') {
                alert('Booked date cannot be empty...!');
                return false;
            } else if (sale_price == '') {
                alert('Sale rice cannot be empty...!');
                return false;
            } else if (max_discount == '') {
                alert('Max discount cannot be empty...!');
                return false;
            } else {
                $.get("<?php echo $siteurl; ?>api.php?type=edit_sale&&id=" + member_id +
                    "&member_type=" + member_type +
                    "&booked_date=" + booked_date +
                    "&installmentCount=" + installmentCount +
                    "&sale_price=" + sale_price +
                    "&max_discount=" + max_discount + "",
                    function(data) {
                        $("#customerResult").html(data);
                    });
            }
        } else {

            if (installmentCount > 0) {
                if (sale_price == '') {
                    alert('Sale rice cannot be empty...!');
                    return false;
                } else if (max_discount == '') {
                    alert('Max discount cannot be empty...!');
                    return false;
                } else if (min_advance == '') {
                    alert('Min advance cannot be empty...!');
                    return false;
                } else if (next_due_date == '') {
                    alert('Next due date cannot be empty...!');
                    return false;
                } else if (balance == '') {
                    alert('Balance cannot be empty...!');
                    return false;
                } else if (monthly_payment == '') {
                    alert('Monthly payment cannot be empty...!');
                    return false;
                } else if (duration == '') {
                    alert('Duration cannot be empty...!');
                    return false;
                } else {
                    $.get("<?php echo $siteurl; ?>api.php?type=edit_sale&&id=" + member_id +
                        "&member_type=" + member_type +
                        "&installmentCount=" + installmentCount +
                        "&sale_price=" + sale_price +
                        "&max_discount=" + max_discount +
                        "&min_advance=" + min_advance +
                        "&next_due_date=" + next_due_date +
                        "&balance=" + balance +
                        "&monthly_payment=" + monthly_payment +
                        "&duration=" + duration + "",
                        function(data) {
                            $("#customerResult").html(data);
                        });
                }

            } else {
                if (booked_date == '') {
                    alert('Booked date cannot be empty...!');
                    return false;
                } else if (sale_price == '') {
                    alert('Sale rice cannot be empty...!');
                    return false;
                } else if (max_discount == '') {
                    alert('Max discount cannot be empty...!');
                    return false;
                } else if (min_advance == '') {
                    alert('Min advance cannot be empty...!');
                    return false;
                } else if (installment_duration == '') {
                    alert('Duration cannot be empty...!');
                    return false;
                } else {
                    $.get("<?php echo $siteurl; ?>api.php?type=edit_sale&&id=" + member_id +
                        "&member_type=" + member_type +
                        "&booked_date=" + booked_date +
                        "&installmentCount=" + installmentCount +
                        "&sale_price=" + sale_price +
                        "&max_discount=" + max_discount +
                        "&min_advance=" + min_advance +
                        "&installment_duration=" + installment_duration + "",
                        function(data) {
                            $("#customerResult").html(data);
                        });
                }

            }
        }
    }

    function validate_product_change() {
        var member_id = $("#member_id").val();
        var newproduct_id = $("#newproduct_id").val();

        if (newproduct_id == '') {
            alert('Please select new product...!');
            return false;
        } else {
            $.get("<?php echo $siteurl; ?>api.php?type=product_change_function&&id=" + member_id +
                "&newproduct_id=" + newproduct_id + "",
                function(data) {
                    $("#customerResult").html(data);
                });
        }
    }

    function remarksValidate() {
        var member_id = $("#member_id").val();
        var remarks = $("#remarks").val();

        if (remarks == '') {
            alert('Please Enter Remarks...!');
            return false;
        } else {
            $.get("<?php echo $siteurl; ?>api.php?type=add-remarks&&id=" + member_id + "&remarks=" + remarks + "",
                function(data) {
                    $("#customerResult").html(data);
                });
        }
    }


    function productremarksValidate() {
        var id = $("#productId").val();
        var remarks = $("#remarks").val();

        if (remarks == '') {
            alert('Please Enter Remarks...!');
            return false;
        } else {
            $.get("<?php echo $siteurl; ?>api.php?type=add-productremarks&&id=" + id +
                "&remarks=" + remarks + "",
                function(data) {
                    $("#customerResult").html(data);
                });
        }
    }
    //END VALIDATION FUNCTIONS//
</script>
