<?php
if (!defined('direct')) {
	die('Sorry');
}
?>
<div class="row">
	<h3>Add Registration:</h3>
	<?php
	if (isset($_POST['submit'])) {
		
		$product_id = ($_POST['product_id']);
		$amount = ($_POST['amount']);
		$status = 'submitted';
		$remarks = ($_POST['remarks']);

		try {
			
			$checkRegQuery = "SELECT * FROM registrations WHERE product_id=:product_id";
			$checkRegSql = $db->prepare($checkRegQuery);
			$checkRegSql->execute(array(':product_id' => $product_id));
			$checkRegCount = $checkRegSql->rowCount();

			if ($checkRegCount > 0) {
				echo "<div class='alert-box alert'>Error...! " . $checkRegCount . " registration exists for this product. Cannot process registration...!</div>";
			} else {
				
				$regQuery = "INSERT INTO registrations(product_id, created_date, created_by, amount, status, remarks) VALUES(:product_id, :created_date, :created_by, :amount, :status, :remarks)";
				$regSql = $db->prepare($regQuery);
				$regSql->execute(array(
					':product_id' => $product_id,
					':created_date' => date("Y-m-d H:i:s"),
					':created_by' => $_SESSION['staffname'],
					':amount' => $amount,
					':status' => $status,
					':remarks' => $remarks
				));

				echo "<div class='alert-box success'>Insurance added</div>";
				echo "<script>window.location='" . $siteurl . "/staff/view-registration';</script>";
			}

		} catch (PDOException $e) {
			echo "<div class='alert-box alert'>" . $e . "</div>";
		}
	}
	?>
	<form name="myForm" action="" method="post" onsubmit="return validateForm();">

		<input type="hidden" name="product_id" id="product_id">
		<div class='large-12 columns' id="info-box"></div>

		<div class="large-12 panel columns">

			<div class="large-12 columns">
				<input type="text" name="product_id_no" id="product_id_no" placeholder="Search Member Product" />
				<div id="suggesstion-box"></div>
				<br>
			</div>    
			
			<div class="large-12 columns">
				<label>Amount:</label>
				<input type="text" name="amount" id="amount">
			</div>

			<div class="large-12 columns">
				<label>Remarks:</label>
				<textarea name="remarks" id="remarks" rows="4" cols="50"></textarea>
			</div>
        </div>   
		
		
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
		
	$("#product_id_no").keyup(function() {		
		$.ajax({			
			type: "POST",			
			url: "get_registration_members_api.php",			
			data: 'term=' + $(this).val(),
			beforeSend: function() {
				$("#product_id_no").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
			},
			success: function(data) {
				$("#suggesstion-box").show();
				$("#suggesstion-box").html(data);
				$("#product_id_no").css("background", "#FFF");
			}		
		});	
	});

    $('#amount').mask("###0.00", { reverse: true });
});

	

	function validateForm() {		
        var product_id = $("#product_id").val();
		var amount = $("#amount").val();

        if (product_id == "" || product_id == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please select product...!</span>");
            return false;
        } else if (amount == "" || amount == 0) {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter amount...!</span>");
            return false;
        } else {
			return true;
		}	
	}

	function selectMember(product_id, engine_no) {	
		console.log(product_id, engine_no);		
		$("#product_id").val(product_id);	
		$("#product_id_no").val(engine_no);		
    	$("#suggesstion-box").hide();
	}
</script>