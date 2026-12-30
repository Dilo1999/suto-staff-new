<?php
	if(!defined('direct')) {
	die('Sorry');
	}
?>
<div class="large-12 columns">
    <form action="" class="custom payment-form">
        <input type="search" id="search" value="" class="form-control"
            placeholder="Search Pending Insurance Registrations">
    </form>
    <table id="myTable" class="large-12 columns">
        <thead>
            <tr>
                <td>Created:</td>
                <td>Created By:</td>
                <td>Model:</td>
                <td>Engine #:</td>
                <td>Reg #:</td>
                <td>Ref #:</td>
                <td>Sumbitted On:</td>
                <td>Paid On:</td>
                <td>Collected On:</td>
                <td>Dipatched On:</td>
                <td>Amount:</td>
                <td>Status:</td>
                <td>Remarks</td>
                <td>Action</td>
            </tr>
        </thead>
        <tbody>
            <?php 
		$query = "SELECT reg.*, pro.engine_no, pro.name, 'Pending Annual' as action FROM registrations as reg JOIN products as pro on reg.product_id = pro.id LEFT JOIN insurance as ins on reg.product_id != ins.product_id ORDER BY reg.created_date DESC";
		$querySql = $db->prepare($query);
		$querySql->execute();
		$queryRows = $querySql->fetchAll(PDO::FETCH_ASSOC);
		
		foreach($queryRows as $queryRows) {
		    echo "<tr>";
		    echo "<td>".$queryRows['created_date']."</td>";
		    echo "<td>".$queryRows['created_by']."</td>";
		    echo "<td>".$queryRows['name']."</td>";
		    echo "<td>".$queryRows['engine_no']."</td>";
		    echo "<td>".$queryRows['registration_number']."</td>";
		    echo "<td>".$queryRows['reference']."</td>";
		    
		    echo "<td style='color:blue;'>".$queryRows['submitted_date']."</td>";
		    echo "<td style='color:blue;'>".$queryRows['paid_date']."</td>";
		    echo "<td style='color:blue;'>".$queryRows['collected_date']."</td>";
		    echo "<td style='color:blue;'>".$queryRows['dispatched_date']."</td>";
		    
		    echo "<td style='text-align:right;'>".number_format($queryRows['amount'], 2)."</td>";
		    
		    if($queryRows['status'] == 'dispatched')
		    {
		        echo "<td><span class='radius alert label'>Dispatched</span></td>";
		    }
		    else if($queryRows['status'] == 'collected')
		    {
		        echo "<td><span class='radius success label'>Collected</span></td>";
		    }
		    else if($queryRows['status'] == 'paid')
		    {
		        echo "<td><span class='radius success label'>Paid</span></td>";
		    }
		    else if($queryRows['status'] == 'submitted')
		    {
		        echo "<td><span class='radius black label'>Submitted</span></td>";
		    }
		    else
		    {
		        echo "<td><span class='radius black label'>Drafted</span></td>";
		    }
		    echo "<td>".$queryRows['remarks']."</td>";
		    echo "<td>".$queryRows['action']."</td>";
		    echo "</tr>";
		}
		?>
        </tbody>
    </table>
</div>

<script src="<?php echo $siteurl;?>javascripts/jquery.colorbox-min.js"></script>
<script src="<?php echo $siteurl;?>javascripts/search.js"></script>
<script src="<?php echo $siteurl;?>javascripts/table.js"></script>
<script src="<?php echo $siteurl;?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
$("#myTable").tablesorter();
$('#myTable').searchable({
    striped: true,
    oddRow: {
        'background-color': '#f5f5f5'
    },
    evenRow: {
        'background-color': '#fff'
    },
    searchType: 'fuzzy'
});
</script>