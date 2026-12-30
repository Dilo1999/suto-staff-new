<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Create Hand-Over:</h3>
	<?php
	if (isset($_POST['submit'])) {

		$product_id = ($_POST['product_id']);
		$member_id = ($_POST['member_id']);

		try {		

			$checkRegQuery = "SELECT * FROM reg_handovers WHERE product_id=:product_id AND member_id=:member_id";
			$checkRegSql = $db->prepare($checkRegQuery);
			$checkRegSql->execute(array(':product_id' => $product_id, ':member_id' => $member_id));
			$checkRegCount = $checkRegSql->rowCount();

			if ($checkRegCount > 0) {
				echo "<div class='alert-box alert'>Error...! " . $checkRegCount . " handover note exists. Cannot create agian...!</div>";
			} else {
				$regQuery = "INSERT INTO reg_handovers(product_id, member_id, created_date, created_by) VALUES(:product_id, :member_id, :created_date, :created_by)";
				$regSql = $db->prepare($regQuery);
				$regSql->execute(array(
					':product_id' => $product_id,
					':member_id' => $member_id,
					':created_date' => date("Y-m-d H:i:s"),
					':created_by' => $_SESSION['staffname']
				));

				$lastRegId = $db->lastInsertId();

				echo "<div class='alert-box success'>Handover note created successfully</div>";
				echo "<script>window.location.href ='" . $siteurl . "print_reghandover/{$lastRegId}';</script>";
			}
		} catch (PDOException $e) {
			echo "<div class='alert-box alert'>" . $e . "</div>";
		}
	}
	?>
	<form name="myForm" action="" method="post" onsubmit="return validateForm();">
		<input type="hidden" name="product_id" id="product_id">
		<input type="hidden" name="member_id" id="member_id">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 panel columns">
            <input type="text" name="member_id_no" id="member_id_no" placeholder="Search Member" />
            <div id="suggesstion-box"></div>
            <br>
        </div>
        <hr>

		<div class="rows">
			<div class="large-12 panel columns">
				<button type="submit" name="submit" class="button">Submit</button>
			</div>
		</div>
	</form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">

$(function() {
	
	$("#member_id_no").keyup(function() {
		
		$.ajax({			
			type: "POST",			
			url: "get_members_nosaletype_api.php",			
			data: 'id_no=' + $(this).val(),
			beforeSend: function() {
				$("#member_id_no").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
			},
			success: function(data) {
				$("#suggesstion-box").show();
				$("#suggesstion-box").html(data);
				$("#member_id_no").css("background", "#FFF");
			}	

		});	
	});
});

function validateForm() {
	
	var product_id = $("#product_id").val();	
	var member_id = $("#member_id").val();
	
	if (member_id == "" || member_id == 0) {
		$("#info-box").empty().addClass("info-box").html("<span>Please select customer...!</span>");
		return false;
	} else if (product_id == "") {
		$("#info-box").empty().addClass("info-box").html("<span>Please select product...!</span>");
		return false;
	} else {
		return true;
	}
}

function selectMember(memberId, memberText, product_id) {		
	$("#product_id").val(product_id);
	$("#member_id").val(memberId);
    $("#member_id_no").text(memberText);
    $("#suggesstion-box").hide();
}
</script>