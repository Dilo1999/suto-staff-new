<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Shipment:</h3>
    <?php
    if (isset($_POST['submit'])) {

        $shipment_name = $_POST['shipment_name'];
        $container_number = $_POST['container_number'];
        $date = $_POST['date'];
        $estimated_date = $_POST['estimated_date'];
        $status = 'draft';

        try {

            $shipmentQuery = "INSERT INTO shipments(shipment_name, container_number, date, estimated_date, status, created_by) VALUES(:shipment_name, :container_number, :date, :estimated_date, :status, :created_by)";
            $shipmentSql = $db->prepare($shipmentQuery);
            $shipmentSql->execute(array(
                ':shipment_name' => $shipment_name,
                ':container_number' => $container_number,
                ':date' => $date,
                ':estimated_date' => $estimated_date,
                ':status' => $status,
                ':created_by' => $_SESSION['staffname'],
            ));
            $lastShipment = $db->lastInsertId();
            echo "<div class='alert-box success'>Shipment added</div>";
            echo "<script>window.location='" . $siteurl . "/staff/detail-shipment/" . $lastShipment . "';</script>";
        } catch (PDOException $e) {
            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
        }
    }
    ?>

    <form method="post" onsubmit="return validateForm();">
        <div class='large-12 columns' id="info-box"></div>

        <div class="large-6 panel columns">
            <label for="">Shipment Name:</label>
            <input type="text" name="shipment_name" id="shipment_name">
        </div>
        <div class="large-6 panel columns">
            <label for="">Container #:</label>
            <input type="text" name="container_number" id="container_number">
        </div>
        <div class="large-6 panel columns">
            <label for="">Shipment Date:</label>
            <input type="text" name="date" id="date">
        </div>
        <div class="large-6 panel columns">
            <label for="">Estimated Date:</label>
            <input type="text" name="estimated_date" id="estimated_date">
        </div>

        <div class="large-12 panel columns">
            <div class="alert-box info radius">Added By: <?php echo $_SESSION['staffname']; ?></div>
            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
            <button type="submit" name="submit" class="button highlight radius">Submit</button>
        </div>
    </form>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {

        $('*[name=from_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=from_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });

        $('*[name=date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()

        });
        $('*[name=estimated_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
        });
    });

    function validateForm() {
        var shipment_name = $("#shipment_name").val();
        var container_number = $("#container_number").val();
        var date = $("#date").val();
        var estimated_date = $("#estimated_date").val();
        var status = $("#status").val();

        if (shipment_name == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter shipment name...!</span>");
            $("#shipment_name").focus();
            return false;
        } else if (container_number == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter container number...!</span>");
            $("#container_number").focus();
            return false;
        } else if (date == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter shipment date...!</span>");
            $("#date").focus();
            return false;
        } else if (estimated_date == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter estimate date...!</span>");
            $("#estimated_date").focus();
            return false;
        } else if (status == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select status...!</span>");
            $("#status").focus();
            return false;
        } else {
            return true;
        }
    }

    $("a.payments").colorbox();
</script>