<?php
	if(isset($_POST['data'])) {
		  define('direct', 'true');
  
  include '../../office/config.php';

  	$data = clean($_POST['data']);
  		$sql = "SELECT * FROM members WHERE fullname LIKE '%".$data."%' OR id_no LIKE '%".$data."%' or contact_no='%".$data."%' LIMIT 3";
  			if($result = $db->query($sql)) {
  				while($row = $result->fetch_assoc()) {
           
  					echo "<a href='?page=view-customer&id=".$row['id']."'>".$row['fullname']." (".$row['id_no'].") (".$row['type'].")</a>";
          

  				}
  			}
  			else {
  				echo "<div class='label alert'>No Records</div>";
  			}
	}

	else {
		header("location: index.php");
		exit();
	}

?>