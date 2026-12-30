<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<style>
input.checkbox {
    display: inline-block;
}
</style>

<div class="row">
    <h3>Add Black-List Customers:</h3>
    <?php
	if (isset($_POST['submit'])) {

		$fullname = ($_POST['fullname']);
		$id_no = ($_POST['id_no']);
		

		if (empty($fullname)) {
			echo "<div class='alert-box alert'>Please Enter Name</div>";
		} else if (empty($id_no)) {
			echo "<div class='alert-box alert'>Please Enter ID Card #</div>";
		} else {

			try {
				$staffQuery = "INSERT into blacklist_customers(fullname, id_no) VALUES (:fullname, :id_no)";
				$staffSql = $db->prepare($staffQuery);
				$staffSql->execute(array(
					':fullname' => $fullname,
					':id_no' => $id_no					
				));

				echo "<div class='alert-box success'>Customer Added To Black-List Successfully</div>";
				echo "<script>window.history.go(-2);</script>";
			} catch (PDOException $e) {
				echo "<div class='alert-box alert'>" . $e . "</div>";
			}
		}
	}

	if (isset($_POST['reset'])) {
		echo "<script>window.location='" . $siteurl . "/staff/view-blacklist';</script>";
	}
	?>

    <form name="myForm" action="" method="post" onsubmit="return validateForm();">

        <div class="large-12 panel columns">
            <label for="">ID Card #:</label>
            <input type="text" name="id_no" id="id_no">
        </div>
        <div class="large-12 panel columns">
            <label for="">Full Name:</label>
            <input type="text" name="fullname" id="fullname" />
        </div>

        <div class="rows">
            <div class="large-12 panel columns">
                <button type="submit" name="submit" class="button">Submit</button>
            </div>
        </div>
    </form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript">
function validateForm() {
    var fullname = $("#fullname").val();
    var id_no = $("#id_no").val();

    if (fullname == '') {
        alert('Please enter full name');
        $("#fullname").focus();
        return false;
    } else if (id_no == '') {
        alert('Please enter id card #');
        $("#id_no").focus();
        return false;
    } else {
        return true;
    }
}
</script>