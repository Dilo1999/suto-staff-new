<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="large-12 columns">
    
    <h4>REMOVE DUPLICATE REMARKS</h4>

    <div class="large-12 panel columns">
        <form action="" method="post">          

            <div class="large-2 columns">
                <button name="submit" class="button small warning" type="submit">Remove</button>
                <button class="button highlight radius" onclick="history.go(-2)">Back</button>
            </div>
        </form>
    </div>

    <?php
    if (isset($_POST['submit'])) {

        $removeQuery = "DELETE FROM remarks WHERE remarks_id  IN 
        (SELECT remarks_id FROM (SELECT MAX(remarks_id) AS remarks_id FROM remarks GROUP BY member_id, remarks, created_date, created_by HAVING COUNT(remarks_id) > 1) temp)";

        $removeSql = $db->prepare($removeQuery);
        $removeSql->execute();
        $removeCount = $removeSql->rowCount();
        echo "{$removeCount} Duplicate Remarks Removed<br><br><br>";      
    }
    ?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

