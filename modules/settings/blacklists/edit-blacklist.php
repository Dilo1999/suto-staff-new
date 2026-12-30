<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
    <h3>Edit User:</h3>
    <?php
	if (isset($_GET['id'])) {
		$blacklistQuery = "SELECT * FROM blacklist_customers WHERE id=:id LIMIT 1";
		$blacklistSql = $db->prepare($blacklistQuery);
		$blacklistSql->execute(array(':id' => $_GET['id']));
		$blacklistCount = $blacklistSql->rowCount();

		if ($blacklistCount == 0) {
			echo "<div class='alert-box alert'>Blacklist Customer Not Found</div>";
		} else {
			if (isset($_POST['submit'])) {

				$fullname = ($_POST['fullname']);
				$id_no = ($_POST['id_no']);
				

				try {
					$sql = $db->prepare("UPDATE blacklist_customers SET fullname=:fullname, id_no=:id_no WHERE id=:id LIMIT 1");
					$sql->execute(array(
						':fullname' => $fullname,
						':id_no' => $id_no,						
						':id' => $_GET['id']
					));

					echo "<div class='alert-box success'>Black-List Customer Updated Successfully</div>";
					echo "<script>window.history.go(-2);</script>";
				} catch (PDOException $e) {
					echo "<div class='alert-box alert'>" . $e . "</div>";
				}
			}


			$blacklistRows = $blacklistSql->fetchAll(PDO::FETCH_ASSOC);
			foreach ($blacklistRows as $blacklistRows) {
	?>
    <form name="myForm" action="" method="post" onsubmit="return validateForm();">


        <div class="large-12 panel columns">
            <label for="">ID Card #:</label>
            <input type="text" name="id_no" id="id_no" value="<?php echo $blacklistRows['id_no']; ?>">
        </div>

        <div class="large-12 panel columns">
            <label for="">Full Name:</label>
            <input type="text" name="fullname" id="fullname" value="<?php echo $blacklistRows['fullname']; ?>">
        </div>

        <div class="rows">
            <div class="large-12 panel columns">
                <button type="submit" name="submit" class="button">Submit</button>
            </div>
        </div>
    </form>
    <?php
			}
		}
	}
	?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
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