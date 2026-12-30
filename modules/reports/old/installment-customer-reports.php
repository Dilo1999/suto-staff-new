<?php 
echo "<table class='large-12 columns' id='datatable'>";
echo "<thead>";
echo "<tr>";
echo "<td>Name</td><td>ID #</td><td>Email</td><td>Contact #</td><td>type</td><td>Guarantor Name</td><td>Guarantor #</td><td>Guarantor ID</td></tr></thead>";

$membersquery= "SELECT * FROM members WHERE type = 'installment'";
		$memberssql = $db->prepare($membersquery);
		$memberssql->execute();
		$membersrows = $memberssql->fetchAll(PDO::FETCH_ASSOC);

		foreach($membersrows as $membersrows) {
			echo "<tr>";
			echo "<td>".$membersrows['fullname']."</td>";
			echo "<td>".$membersrows['id_no']."</td>";
			echo "<td>".$membersrows['email']."</td>";
			echo "<td>".$membersrows['contact_no']."</td>";
			echo "<td><span class='label warning'>Installment</span></td>";
			echo "<td>".$membersrows['guarantor_name']."</td>";
			echo "<td>".$membersrows['guarantor_contact']."</td>";
			echo "<td>".$membersrows['guarantor_id']."</td>";

		
		
		echo "</tr>";

		}
		echo "</table>";

	
?>