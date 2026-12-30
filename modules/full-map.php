<?php
if (!defined('direct')) {
	die('Sorry');
} ?>

<div class="row">
	<h2>View Data Under:</h2>

	<?php
	$sql = "SELECT * FROM locations order by id ASC";
	$q = $db->prepare($sql);
	$q->execute();

	$rows = $q->fetchAll(PDO::FETCH_ASSOC);
	echo "<div class='large-4 columns'>";
	echo "Select Agent";
	echo "<select id='agent_id'>";
	foreach ($rows as $row) {
		echo "<option value='" . $row['id'] . "'>" . $row['name'] . "</a>";
	}
	echo "</select>";
	echo "</div>";
	?>

	<div class="large-4 columns">
		Data Type:
		<select name="" id="type">
			<option value="data-installments">Installment</option>
			<option value="data-payments">Payments</option>
			<option value="data-members">Customers</option>
			<option value="cash-sale-payments">Cash Sale payments</option>
			<option value="product">Products</option>
		</select>
	</div>

	<div class="large-4 columns">
		<button id="submit1" class="tiny prefix warning button">Submit</button>
	</div>

	<div id="ajaxResult">

	</div>
</div>


<script>
	$("#submit1").click(function() {
		var id = $("#agent_id").val();
		var type = $("#type").val();

		$.get('<?php echo $siteurl; ?>api.php', {
			'id': id,
			'type': type
		}, function(data) {

			$("#ajaxResult").html(data);




		});
	});
</script>