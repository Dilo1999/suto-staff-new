<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Edit Shipment:</h3>
    <?php
    if (isset($_GET['id'])) {
        $shipmentQuery = "SELECT * FROM shipments WHERE shipment_id=:shipment_id LIMIT 1";
        $shipmentSql = $db->prepare($shipmentQuery);
        $shipmentSql->execute(array(':shipment_id' => $_GET['id']));
        $shipmentCount = $shipmentSql->rowCount();

        if ($shipmentCount == 0) {
            echo "<div class='alert-box alert'>Shipment Not Found</div>";
        } else {
            if (isset($_POST['submit'])) {
                $shipment_name = $_POST['shipment_name'];
                $container_number = $_POST['container_number'];
                $date = ($_POST['date']);
                $estimated_date = ($_POST['estimated_date']);
                $status = ($_POST['status']);

                try {

                    if ($status == 'cleared') {

                        $agent_id = ($_POST['agent_id']);

                        $sql = $db->prepare("UPDATE shipments SET shipment_name=:shipment_name, container_number=:container_number, date=:date, estimated_date=:estimated_date, cleared_date=:cleared_date, status=:status, agent_id=:agent_id WHERE shipment_id=:shipment_id LIMIT 1");
                        $sql->execute(array(
                            ':shipment_name' => $shipment_name,
                            ':container_number' => $container_number,
                            ':date' => $date,
                            ':estimated_date' => $estimated_date,
                            ':cleared_date' => date('Y-m-d H:i:s'),
                            ':status' => $status,
                            ':agent_id' => $agent_id,
                            ':shipment_id' => $_GET['id'],
                        ));

                        $sql = $db->prepare("UPDATE products SET status=:status, agent_id=:agent_id WHERE shipment_id=:shipment_id");
                        $sql->execute(array(
                            ':status' => 'available',
                            ':agent_id' => $agent_id,
                            ':shipment_id' => $_GET['id'],
                        ));
                    } else if ($status == 'arrived') {

                        $sql = $db->prepare("UPDATE shipments SET shipment_name=:shipment_name, container_number=:container_number, date=:date, estimated_date=:estimated_date, arrived_date=:arrived_date, status=:status, agent_id=:agent_id WHERE shipment_id=:shipment_id LIMIT 1");
                        $sql->execute(array(
                            ':shipment_name' => $shipment_name,
                            ':container_number' => $container_number,
                            ':date' => $date,
                            ':estimated_date' => $estimated_date,
                            ':arrived_date' => date('Y-m-d H:i:s'),
                            ':status' => $status,
                            ':agent_id' => null,
                            ':shipment_id' => $_GET['id'],
                        ));

                        $sql = $db->prepare("UPDATE products SET status=:status WHERE shipment_id=:shipment_id");
                        $sql->execute(array(
                            ':status' => 'arrived',
                            ':shipment_id' => $_GET['id'],
                        ));
                    } else if ($status == 'pending') {

                        $sql = $db->prepare("UPDATE shipments SET shipment_name=:shipment_name, container_number=:container_number, date=:date, estimated_date=:estimated_date, arrived_date=:arrived_date, status=:status, agent_id=:agent_id WHERE shipment_id=:shipment_id LIMIT 1");
                        $sql->execute(array(
                            ':shipment_name' => $shipment_name,
                            ':container_number' => $container_number,
                            ':date' => $date,
                            ':estimated_date' => $estimated_date,
                            ':arrived_date' => null,
                            ':status' => $status,
                            ':agent_id' => null,
                            ':shipment_id' => $_GET['id'],
                        ));

                        $sql = $db->prepare("UPDATE products SET status=:status WHERE shipment_id=:shipment_id");
                        $sql->execute(array(
                            ':status' => 'container',
                            ':shipment_id' => $_GET['id'],
                        ));
                    } else {

                        $sql = $db->prepare("UPDATE shipments SET shipment_name=:shipment_name, container_number=:container_number, date=:date, estimated_date=:estimated_date, arrived_date=:arrived_date, cleared_date=:cleared_date, status=:status, agent_id=:agent_id WHERE shipment_id=:shipment_id LIMIT 1");
                        $sql->execute(array(
                            ':shipment_name' => $shipment_name,
                            ':container_number' => $container_number,
                            ':date' => $date,
                            ':estimated_date' => $estimated_date,
                            ':arrived_date' => null,
                            ':cleared_date' => null,
                            ':status' => $status,
                            ':agent_id' => null,
                            ':shipment_id' => $_GET['id'],
                        ));

                        $sql = $db->prepare("UPDATE products SET status=:status WHERE shipment_id=:shipment_id");
                        $sql->execute(array(
                            ':status' => 'draft',
                            ':shipment_id' => $_GET['id'],
                        ));
                    }

                    echo "<div class='alert-box succes'>Update Successful</div>";
                    echo "<script>window.location='" . $siteurl . "/staff/view-shipment';</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }

            $shipmentRows = $shipmentSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($shipmentRows as $shipmentRows) {
    ?>
                <form method="post" onsubmit="return validateForm();">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-6 panel columns">
                        <label for="">Shipment Name:</label>
                        <input type="text" name="shipment_name" id="shipment_name" value="<?php echo $shipmentRows['shipment_name']; ?>">
                    </div>
                    <div class="large-6 panel columns">
                        <label for="">Container #:</label>
                        <input type="text" name="container_number" id="container_number" value="<?php echo $shipmentRows['container_number']; ?>">
                    </div>
                    <div class="large-6 panel columns">
                        <label for="">Date:</label>
                        <input type="text" name="date" id="date" value="<?php echo $shipmentRows['date']; ?>">
                    </div>
                    <div class="large-6 panel columns">
                        <label for="">Estimated Date:</label>
                        <input type="text" name="estimated_date" id="estimated_date" value="<?php echo $shipmentRows['estimated_date']; ?>">
                    </div>
                    <div class="large-12 panel columns">
                        <select name="status" id="status">
                            <option value="draft" <?php if ($shipmentRows['status'] == "draft") {
                                                        echo "selected";
                                                    } ?>>Draft</option>
                            <option value="pending" <?php if ($shipmentRows['status'] == "pending") {
                                                        echo "selected";
                                                    } ?>>Pending</option>
                            <option value="arrived" <?php if ($shipmentRows['status'] == "arrived") {
                                                        echo "selected";
                                                    } ?>>Arrived</option>
                            <option value="cleared" <?php if ($shipmentRows['status'] == "cleared") {
                                                        echo "selected";
                                                    } ?>>Cleared</option>
                        </select>
                    </div>

                    <div class="large-12 panel columns" id="locationDiv">
                        <label for="">Location:</label>
                        <select name="agent_id" id="agent_id">
                            <?php
                            $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
                            $locationsSql = $db->prepare($locationsQuery);
                            $locationsSql->execute();
                            $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($locationsRows as $locationsRows) {
                                if ($locationsRows['id'] == $shipmentRows['agent_id']) {
                                    echo "<option value=" . $locationsRows['id'] . " selected>" . $locationsRows['name'] . "</option>";
                                } else {
                                    echo "<option value=" . $locationsRows['id'] . " >" . $locationsRows['name'] . "</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="large-12 panel columns">
                        <div class="alert-box info radius">Updated By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                        <button type="submit" name="submit" class="button highlight radius">Update</button>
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
    $(document).ready(function() {
        if ($("#status").val() == 'cleared') {
            $("#locationDiv").show();
        } else {
            $("#locationDiv").hide();
        }

        $('*[name=from_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=to_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
    });

    $("#status").on('change', function() {
        $("#locationDiv").hide();

        var status = $(this).val();
        if (status == 'cleared') {
            $("#locationDiv").show();
        }
    });

    function validateForm() {
        var shipment_name = $("#shipment_name").val();
        var container_number = $("#container_number").val();
        var date = $("#date").val();
        var estimated_date = $("#estimated_date").val();
        var status = $("#status").val();
        var agent_id = $("#agent_id").val();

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
        } else if (status == 'cleared' && agent_id == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select clearance location...!</span>");
            $("#agent_id").focus();
            return false;
        } else {
            return true;
        }
    }
</script>