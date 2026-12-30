<?php 
echo "<table class='large-12 columns' id='datatable'>";
echo "<thead>";
echo "<tr>";
echo "<td>Name</td><td>ID #</td><td>Email</td><td>Contact #</td><td>Guarantor Name</td><td>Guarantor #</td><td>Guarantor ID</td><td>Full Cash Bikes</td></tr></thead>";

$membersquery= "SELECT mem.fullname, mem.id_no, mem.email, mem.contact_no, mem.guarantor_name, mem.guarantor_contact, mem.guarantor_id, count(DISTINCT pay.id) as fullcash FROM members as mem LEFT JOIN payments as pay ON mem.id = pay.id LEFT JOIN installments as inst ON pay.installment_id = inst.user WHERE pay.type = 'cash'or pay.type = 'installment' GROUP by mem.id_no ORDER by mem.id_no";
// ,mem.id_no,mem.email,mem.contact_no,mem.guarantor_name,mem.guarantor_contact,mem.guarantor_id
		$memberssql = $db->prepare($membersquery);
		$memberssql->execute();
		$membersrows = $memberssql->fetchAll(PDO::FETCH_ASSOC);

		foreach($membersrows as $membersrows) {
			echo "<tr>";
			echo "<td>".$membersrows['fullname']."</td>";
			echo "<td>".$membersrows['id_no']."</td>";
			echo "<td>".$membersrows['email']."</td>";
			echo "<td>".$membersrows['contact_no']."</td>";
			echo "<td>".$membersrows['guarantor_name']."</td>";
			echo "<td>".$membersrows['guarantor_contact']."</td>";
			echo "<td>".$membersrows['guarantor_id']."</td>";
			echo "<td>".$membersrows['fullcash']."</td>";
		}
		
		echo "</tr>";


		echo "</table>";
	?>
