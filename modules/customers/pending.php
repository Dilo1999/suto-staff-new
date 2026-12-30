<?php
if (!defined('direct')) {
	die('Sorry No Direct Access');
}
?>

<div class="large-12 columns">
	<h4>APPROVE BOOKINGS</h4>
	<input type="search" id="search" value="" placeholder="Search Bookings">
	<hr>

	<table id="example" class="display nowrap" style="width:100%; overflow-x: scroll;">
		<thead>
			<tr>
				<td>Location:</td>
				<td>Type:</td>
				<td>Booke On:</td>
				<td>Product:</td>
				<th>Customer:</th>
				<td>Duration:</td>
				<td>Price:</td>
				<td>Max. Discount</td>
				<td>Min. Advance</td>
				<td>Action:</td>
			</tr>
		</thead>
		<tbody>
			<?php
			$memQuery = "Select mem.id as member_id, mem.booked_date, pro.name as model, pro.engine_no, pro.color, mem.id_no, mem.fullname, mem.contact_no, mem.type, loc.name as location, mem.installment_duration, mem.sale_price, mem.max_discount, mem.min_advance FROM members as mem JOIN products as pro on mem.product = pro.id JOIN locations as loc on mem.agent_id = loc.id WHERE mem.status = 'booked' ORDER BY mem.booked_date;";
			$memSql = $db->prepare($memQuery);
			$memSql->execute();
			$memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);

			foreach ($memRows as $memRows) {
				echo "<tr>";
				echo "<td>" . $memRows['location'] . "</td>";
				echo "<td>" . $memRows['type'] . "</td>";
				echo "<td>" . $memRows['booked_date'] . "</td>";
				echo "<td>{$memRows['model']} - {$memRows['engine_no']} - {$memRows['color']}</td>";
				echo "<td>{$memRows['fullname']} - {$memRows['id_no']} - {$memRows['contact_no']}</td>";
				echo "<td>" . $memRows['installment_duration'] . "</td>";
				echo "<td>" . $memRows['sale_price'] . "</td>";
				echo "<td>" . $memRows['max_discount'] . "</td>";
				echo "<td>" . $memRows['min_advance'] . "</td>";
				echo "<td>
	    				<a href='" . $siteurl . "customer/" . $memRows['member_id'] . "' class='tiny button success'>View</a>
	    				<a href='" . $siteurl . "api.php?type=release&id=" . $memRows['member_id'] . "' class='tiny alert button payments'>Remove</a>
						<a class='tiny button highlight' href='" . $siteurl . "edit-customer/" . $memRows['member_id'] . "'>Edit</a>
	    				<a class='tiny button alert' href='" . $siteurl . "create-installment/" . $memRows['member_id'] . "'>Add Installment</a>
					  </td>";
				echo "</tr>";
			}
			?>
		</tbody>
	</table>
</div>