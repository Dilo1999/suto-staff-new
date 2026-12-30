<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Ownership Transfer:</h3>
    <?php
    if (isset($_POST['submit'])) {
        $product_id = ($_POST['product_id']);
        $amount = ($_POST['amount']);
        $status = ($_POST['status']);
        $remarks = ($_POST['remarks']);

        try {
            $checkOwnQuery = "SELECT * FROM ownershiptransfer WHERE product_id=:product_id";
            $checkOwnSql = $db->prepare($checkOwnQuery);
            $checkOwnSql->execute(array(':product_id' => $product_id));
            $checkOwnCount = $checkOwnSql->rowCount();

            if ($checkOwnCount > 0) {
                echo "<div class='alert-box alert'>Error...! " . $checkOwnCount . " ownershiptransfer exists for this product. Cannot process ownershiptransfer...!</div>";
            } else {
                $regQuery = "INSERT INTO ownershiptransfer(product_id, created_date, created_by, amount, status, remarks) VALUES(:product_id, :created_date, :created_by, :amount, :status, :remarks)";
                $regSql = $db->prepare($regQuery);
                $regSql->execute(array(
                    ':product_id' => $product_id,
                    ':created_date' => date('Y-m-d H:i:s'),
                    ':created_by' => $_SESSION['staffname'],
                    ':amount' => $amount,
                    ':status' => $status,
                    ':remarks' => $remarks
                ));

                echo "<div class='alert-box success'>Ownership Transfer Added</div>";
                echo "<script>window.location='" . $siteurl . "/staff/view-ownershiptransfer';</script>";
            }
        } catch (PDOException $e) {
            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
        }
    }

    ?>
    <form name="myForm" action="" method="post" onsubmit="return validateForm();">

        <div class="large-12 panel columns">
            <label for="">Select Product</label>
            <select name="product_id" id="product_id">
                <option value="">Select</option>
                <?php
                $productQuery = "SELECT mem.fullname, mem.id_no, mem.status, pro.id, pro.name, pro.engine_no
				FROM members as mem
				LEFT JOIN products as pro on mem.id = pro.user
				WHERE mem.status IN ('sold', 'approved') 
				ORDER by mem.fullname ASC";

                $productSql = $db->prepare($productQuery);
                $productSql->execute();
                $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($productRows as $productRows) {
                ?>
                    <option value="<?php echo $productRows['id']; ?>">
                        <?php echo $productRows['name']; ?> | <?php echo $productRows['engine_no']; ?> |
                        <?php echo $productRows['status']; ?> | (<?php echo $productRows['fullname']; ?> |
                        <?php echo $productRows['id_no']; ?>)
                    </option>
                <?php
                }
                ?>
            </select>
        </div>

        <div class="large-12 panel columns">
            <label for="">Status:</label>
            <select name="status" id="status">
                <option value="drafted" selected>Drafted</option>
                <option value="submitted" disabled>Submitted</option>
                <option value="paid" disabled>Paid</option>
                <option value="collected" disabled>Collected</option>
            </select>
        </div>

        <div class="large-12 panel columns">
            <label for="">Amount:</label>
            <input type="text" name="amount" id="amount">
        </div>

        <div class="large-12 panel columns">
            <label for="">Remarks:</label>
            <textarea name="remarks" id="remarks" rows="4" cols="50"></textarea>
        </div>

        <div class="large-12 panel columns">
            <button type="submit" name="submit" class="button">Submit</button>
        </div>

    </form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<script type="text/javascript">
    $(document).ready(function() {
        $('#amount').mask("###0.00", {
            reverse: true
        });
    });

    function validateForm() {
        var amount = $("#amount").val();
        if (amount == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter amount...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>