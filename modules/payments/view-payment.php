<?php
if (!defined('direct')) {
  die('Sorry');
} ?>

<div class="large-12 columns">
	<h4>PAYMENTS
		<a class="radius success label" style="color:white; float:right; padding: 10px;" href="pay_other_payment">Add Other Payment</a>
	</h4>

	<form action="" method="post" onsubmit="return validateFilter();">
		<div class="large-2 columns">
			<label for="">Location:</label>
			<select name="f_location" id="f_location">
				<option value="">Select Location</option>
				<?php
    $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
    $locationsSql = $db->prepare($locationsQuery);
    $locationsSql->execute();
    $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($locationsRows as $locationsRows) { ?>
					<option value="<?php echo $locationsRows['id']; ?>" <?php if ($locationsRows['id'] == $_SESSION['agent_id']) {
  echo 'selected';
} ?>>
						<?php echo "{$locationsRows['name']} ({$locationsRows['type']})"; ?></option>
				<?php }
    ?>
			</select>
		</div>

		<button type="submit" name="btnFilterForm" id="btnFilterForm" class="button success tiny" style="margin-top: 21px;">Find</button>
		<hr>
	</form>

	<?php if (isset($_POST['btnFilterForm'])) { ?>

		<table id="example" class="display nowrap" style="width:100%;">
			<thead>
				<tr>
					<td>Paid Date</td>
					<td>Location</td>
					<td>Type</td>
					<td>Mode</td>
					<td>Product</td>
					<td>Customer</td>
					<td>Ref #</td>
					<td>Ref Date</td>
					<td>Taken by</td>
					<td>Settled</td>
					<td>Amount</td>
          <td>Discount</td>
          <td>Final Amount</td>
					<td>Actions</td>
				</tr>
			</thead>
			<tbody>
				<?php
    $payMasterQuery = "SELECT paym.id, paym.payment_date, paym.installment_id, paym.method, paym.amount, paym.referenceNumber, paym.referenceDate, paym.needDiscountApproval, paym.isSettled,
				mempro.member_product_id,
				mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no,
				pro.id as product_id, pro.name as modelName, pro.engine_no,
				loc.id as locationId, loc.name as locationName,
				staff.fullname as staffName
				FROM payment_master as paym
				JOIN locations as loc on paym.agent_id = loc.id
				JOIN members as mem on paym.user = mem.id
				JOIN member_products as mempro on mem.id = mempro.member_id
				JOIN products as pro on mempro.product_id = pro.id
				JOIN sales_staff as staff on paym.taken_by = staff.id
				WHERE paym.agent_id=:f_location AND DATE(paym.payment_date) = CURDATE()
				ORDER by paym.payment_date";

    $payMasterSql = $db->prepare($payMasterQuery);
    $payMasterSql->execute([':f_location' => $_POST['f_location']]);
    $payMasterRows = $payMasterSql->fetchAll(PDO::FETCH_ASSOC);

    foreach ($payMasterRows as $payMasterQuery) {
      echo '<tr>';
      echo '<td>' . date('Y-m-d H:i:s', strtotime($payMasterQuery['payment_date'])) . '</td>';
      echo "<td>{$payMasterQuery['locationName']}</td>";

      if (empty($payMasterQuery['installment_id'])) {
        echo "<td style='color: red;'>Installment</td>";
      } else {
        echo "<td style='color: blue;'>Normal</td>";
      }

      echo "<td style='text-transform: capitalize;'>{$payMasterQuery['method']}</td>";

      if (empty($payMasterQuery['member_product_id'])) {
        echo "<td style='color: red;'>NO PRODUCT ASSIGNED YET</td>";
      } else {
        echo "<td style='color: blue;'>{$payMasterQuery['modelName']} ({$payMasterQuery['engine_no']})</td>";
      }
      echo "<td style='color: blue;'>{$payMasterQuery['fullname']} - {$payMasterQuery['id_no']}</td>";

      echo "<td>{$payMasterQuery['referenceNumber']}</td>";
      echo '<td>' . date('Y-m-d', strtotime($payMasterQuery['referenceDate'])) . '</td>';
      echo "<td>{$payMasterQuery['staffName']}</td>";
      
      echo '<td>';
      if ($payMasterRows['isSettled'] == true) {
          echo "<i class='fa fa-check' aria-hidden='true' style='color:green;'></i>";
      } else {
          echo "<i class='fa fa-times' aria-hidden='true' style='color:red;'></i>";
      }
      echo '</td>';
      
      echo "<td style='text-align:right;'>" . number_format($payMasterQuery['amount'] + $payMasterQuery['max_discount'], 2) . '</td>';
      echo "<td style='text-align:right;'>" . number_format($payMasterQuery['max_discount'], 2) . '</td>';
      echo "<td style='text-align:right;'>" . number_format($payMasterQuery['amount'], 2) . '</td>';

      if ($payMasterQuery['needDiscountApproval']) {
        echo "<td style='text-align:right;'>
						<a class='radius label' style='color:white; background-color: blue;' href='" .
          $siteurl .
          'approve-payment/' .
          $payMasterQuery['id'] .
          "'>Approval</a>
						</td>";
      } else {
        echo "<td style='text-align:right;'>
						<a class='radius label' style='color:white; background-color: orange;' href='" .
          $siteurl .
          'edit_booking_pay/' .
          $payMasterQuery['id'] .
          "'>Edit</a>
						</td>";
      }
      echo '</tr>';
    }
    ?>
			</tbody>
		</table>
	<?php } ?>
	<hr>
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
	$(document).ready(function() {
		if (window.history.replaceState) {
			window.history.replaceState(null, null, window.location.href);
		}

		$('#example').DataTable({
			lengthChange: true,
			responsive: true,
			searching: true,
			scrollX: false,
			lengthMenu: [
				[50, 100, 250, -1],
				[50, 100, 250, 'All'],
			],
			order: [
				[0, 'desc']
			],
		});
	});



	function validateFilter(event) {
		event.preventDefault();
	}
</script>
