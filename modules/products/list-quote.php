<?php 

	if(!defined('direct')) {
	die('..');
	}
	?>
<div class="row">
    <h2>Listing Quotations</h2>

    <table class="large-12 columns">
        <thead>
            <tr>
                <td>Customer Name:</td>
                <td>Contact Number:</td>
                <td>Date:</td>
                <td>Print:</td>
            </tr>
        </thead>
        <?php 		
		$sql = "SELECT * FROM quotes WHERE agent_id=:agent ORDER by id DESC";		
		$q = $db->prepare($sql);		
		$q->execute(array(':agent' => $_SESSION['agent_id']));		
		$rows = $q->fetchAll(PDO::FETCH_ASSOC);		
		foreach($rows as $row) {			
			?>
        <tr>
            <td><?php echo $row['customer_name'];?></td>
            <td><?php echo $row['contact'];?></td>
            <td><?php echo $row['id_no'];?></td>
            <td>
                <a class="small button alert" target="_blank"
                    href="<?php echo $siteurl;?>modules/reports/print-quote.php?id=<?php echo $row['id'];?>">Print</a>
            </td>
        </tr>
        <?php 
					}
					?>
        </thead>
    </table>
</div>