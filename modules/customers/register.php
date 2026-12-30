<?php
if (!defined('direct')) {
    die('Sorry');
}
if (!isset($_GET['id'])) {
    echo "<script>window.location='" . $siteurl . "available-products';</script>";
}
?>
<div class="row">
    <div class="large-12 columns">
        <h2><i class="fa fa-motorcycle"></i>Register Customer</h2>
        <?php

        if (isset($_POST['submit'])) {
            $sql = "SELECT * FROM members WHERE type=:type AND id_no=:id";
            $q = $db->prepare($sql);
            $q->execute(array(
                ':type' => "installment",
                ':id' => $_POST['id_no']
            ));
            $rows = $q->rowCount();
            if ($rows == 1) {
                echo "<div class='alert-box alert'>Customer Already Exists in installment</div>";
            } else {

                try {
                    $sql = "INSERT Into members (fullname,customer_type,id_no, contact_no,email,address,island,guarantor_name,guarantor_contact,guarantor_id,guarantor_email,alternative_name, alternative_contact, alternative_id, alternative_relationship, date,agent_id,type,advance,product,installment_duration,status,registered_by,team_name,staff_referral, zone)
				            VALUES (:fullname,:customer_type,:id_no,:contact_no,:email,:address,:island,:guarantor_name,:guarantor_contact,:guarantor_id,:guarantor_email, :alternative_name, :alternative_contact, :alternative_id, :alternative_relationship, :date,:agent_id,:type,:advance,:product,:installment_duration,:status,:registered_by,:team_name,:staff_referral,:zone)";
                    $q = $db->prepare($sql);
                    $status = "pending";

                    $q->execute(array(
                        ':fullname' => $_POST['name'],
                        ':customer_type' => $_POST['customer_type'],
                        ':id_no' => $_POST['id_no'],
                        ':contact_no' => $_POST['contact_no'],
                        ':email' => $_POST['email'],
                        ':address' => $_POST['address'],
                        ':island' => $_POST['island'],

                        ':guarantor_name' => $_POST['g_name'],
                        ':guarantor_contact' => $_POST['g_contact'],
                        ':guarantor_id' => $_POST['g_id'],
                        ':guarantor_email' => $_POST['g_email'],

                        ':alternative_name' => $_POST['alternative_name'],
                        ':alternative_contact' => $_POST['alternative_contact'],
                        ':alternative_id' => $_POST['alternative_id'],
                        ':alternative_relationship' => $_POST['alternative_relationship'],

                        ':date' => date('Y-m-d H:i:s'),
                        ':agent_id' => $_SESSION['agent_id'],
                        ':type' => "installment",
                        ':advance' => $_POST['advance'],
                        ':product' => $_POST['product'],
                        ':installment_duration' => $_POST['duration'],
                        ':status' => $status,
                        ':registered_by' => $_SESSION['staff_id'],
                        ':team_name' => $_POST['team_name'],
                        ':staff_referral' => $_POST['staff_referral'],
                        ':zone' => $_POST['zone']
                    ));

                    $update = $db->prepare("UPDATE products SET booked='yes' WHERE id='" . $_POST['product'] . "'");
                    $update->execute();
                    echo "<div class='alert-box success'>Thanks Customer Has Been Registered & Waiting for Installment</div>";
                } catch (PDOException $e) {
                    echo "<div class='alert-box'>" . $e . "</div>";
                }
            }
        }
        $_SESSION['key'] = mt_rand(1, 1000);
        ?>

        <form action="" method="post" class="custom large-12 columns" onsubmit="return checkCustomerForm();">
            <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">

            <div class="large-12 columns">

                <div class="large-4 columns">
                    <fieldset>
                        <legend>Customer Information</legend>

                        <div class="large-6 columns">
                            <label for="">Monthly Payment method</label>
                            <select name="customer_type" id="">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                        <div class="large-6 columns">
                            <label for="">ID Card</label>
                            <input type="text" id="id_no" name="id_no">
                        </div>
                        <div class="large-6 columns">
                            <label>Name:</label>
                            <input type="text" name="name" id="name">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Contact No:</label>
                            <input type="text" id="contact_no" name="contact_no">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Address:</label>
                            <input type="text" name="address" id="addr">
                        </div>
                        <div class="large-6 columns">
                            <label>Zone:</label>
                            <input type="text" name="zone" id="zone">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Email</label>
                            <input type="text" id="email" name="email">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Island</label>
                            <input type="text" id="island" name="island">
                        </div>
                    </fieldset>
                </div>

                <div class="large-4 columns">
                    <fieldset>
                        <legend>Guarantor Information</legend>
                        <div class="large-6 columns">
                            <label for="">ID Card</label>
                            <input type="text" id="g_id" name="g_id">
                        </div>
                        <div class="large-6 columns">
                            <label>Name:</label>
                            <input type="text" name="g_name" id="g_name">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Contact No:</label>
                            <input type="text" id="g_contact" name="g_contact">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Address:</label>
                            <input type="text" name="g_address" id="g_addr">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Email</label>
                            <input type="text" id="email" name="g_email">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Island</label>
                            <input type="text" id="g_island" name="g_island">
                        </div>
                    </fieldset>
                </div>

                <div class="large-4 columns">
                    <fieldset style="color: blue">
                        <legend>Alternative Customer Details:</legend>

                        <div class="large-12 columns">
                            <label for="">Full Name:</label>
                            <input type="text" id="alternative_name" name="alternative_name">
                        </div>
                        <div class="large-6 columns">
                            <label for="">ID no:</label>
                            <input type="text" id="alternative_id" name="alternative_id">
                        </div>
                        <div class="large-6 columns">
                            <label for="">Contct No:</label>
                            <input type="text" id="alternative_contact" name="alternative_contact">
                        </div>
                        <div class="large-12 columns">
                            <label for="">Relationship:</label>
                            <input type="text" id="alternative_relationship" name="alternative_relationship">
                        </div>
                    </fieldset>
                </div>
            </div>
            <div class="large-12 columns">
                <fieldset>
                    <legend>Installment Details:</legend>

                    <div class="large-12 columns">
                        <label for="">Product</label>
                        <?php
                        $sql = "SELECT * FROM products WHERE id=:id AND status=:status AND booked=:booked LIMIT 1";
                        $q = $db->prepare($sql);
                        $q->execute(array(
                            ':id' => $_GET['id'],
                            ':status' => "0",
                            ':booked' => ""
                        ));

                        $row = $q->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($row as $row) {
                            $query = "SELECT * FROM members WHERE product='" . $row['id'] . "'";
                            $qq = $db->prepare($query);
                            $qq->execute();
                            $RowCount = $qq->rowCount();
                            if ($RowCount == 0) {
                        ?>
                                <input value="<?php echo $row['id']; ?>" name="product" type="hidden">
                                <div class="alert-box alert"><?php echo $row['name']; ?> | <?php echo $row['engine_no']; ?> | <?php echo $row['color']; ?></div>
                        <?php
                            }
                            if ($RowCount == 1) {
                                echo "<div class='alert-box alert'>Sorry, But Product is not available, or booked by another customer</div>";
                            }
                        } ?>
                    </div>

                    <div class="large-3 columns">
                        <label for="">Advance Payment</label>
                        <input type="text" name="advance" id="advance" autocomplete="off">
                        <div>Minimum Advance: <span id="min_advance"></span></div>
                        <input type="hidden" id="min_advance_input" value="">
                    </div>
                    <div class="large-3 columns">
                        <label for="">Installment Duration</label>
                        <input type="text" id="duration" name="duration" autocomplete="off">
                    </div>
                    <div class="large-3 columns">
                        <label for="">Team:</label>
                        <select name="team_name">
                            <option value="">Select</option>
                            <?php
                            $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
                            $locationsSql = $db->prepare($locationsQuery);
                            $locationsSql->execute();
                            $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($locationsRows as $locationsRows) {
                            ?>
                                <option value="<?php echo $locationsRows['name']; ?>" <?php if ($locationsRows['id'] == $_SESSION['agent_id']) {
                                                                                            echo "selected";
                                                                                        } ?>><?php echo $locationsRows['name']; ?></option>
                            <?php
                            }
                            ?>
                        </select>
                    </div>
                    <div class="large-3 columns">
                        <label for="">Referral:</label>
                        <select name="staff_referral">
                            <option value="">Select</option>
                            <?php
                            $staffQuery = "SELECT * FROM sales_staff WHERE status = '1' ORDER BY fullname ASC";
                            $staffSql = $db->prepare($staffQuery);
                            $staffSql->execute();
                            $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($staffRows as $staffRows) {
                            ?>
                                <option value="<?php echo $staffRows['fullname']; ?>" <?php if ($staffRows['fullname'] == $_SESSION['staffname']) {
                                                                                            echo "selected";
                                                                                        } ?>><?php echo $staffRows['fullname']; ?></option>
                            <?php
                            }
                            ?>
                        </select>
                    </div>

                </fieldset>
            </div>

            <div class="large-12 columns">
                <button type="submit" name="submit" class="button highlight radius">Register</button>
            </div>
        </form>
    </div>
</div>

<script>
    $(function() {
        $("#id_no").bind("keyup keydown paste", function() {
            var id = $(this).val();
            var url = "<?php echo $siteurl; ?>id.php?id=" + id + "";

            $.getJSON(url, function(data) {
                $.each(data.product, function(i, product) {
                    var name = product.name;
                    var house = product.house_name;
                    var island = product.island;

                    if (name !== "") {
                        $("#name").val(name);
                        $("#addr").val(house);
                        $("#island").val(island);
                    }
                });
            });
        });

        $("#g_id").bind("keyup keydown paste", function() {
            var id = $(this).val();
            var url = "<?php echo $siteurl; ?>id.php?id=" + id + "";

            $.getJSON(url, function(data) {
                $.each(data.product, function(i, product) {
                    var newRow = product.id;
                    var name = product.name;
                    var house = product.house_name;
                    var island = product.island;
                    var color = product.color;
                    var discount = product.discount;
                    if (name !== "") {
                        $("#g_name").val(name);
                        $("#g_addr").val(house);
                        $("#g_island").val(island);
                    }
                });
            });
        });
    });

    $(document).ready(function() {
        var id = "<?php echo $_GET['id']; ?>";
        var url = "<?php echo $siteurl; ?>api.php?type=getminprice&id=" + id + "";
        $.get(url, function(data) {
            var min_advance = data;
            $("#min_advance").html(min_advance);
            $("#min_advance_input").val(min_advance);
        });
    });

    function checkCustomerForm() {
        var name = $("#name").val();
        var id_no = $("#id_no").val();
        var contact_no = $("#contact_no").val();

        var zone = $("#zone").val();
        var team_name = $("#team_name").val();
        var staff_referral = $("#staff_referral").val();

        var g_name = $("#g_name").val();
        var g_contact = $("#g_contact").val();
        var g_id = $('#g_id').val();

        var at_name = $("#alternative_name").val();
        var at_contact = $("#alternative_contact").val();
        var at_id = $('#alternative_id').val();
        var at_relationship = $('#alternative_relationship').val();

        var product = $("#product").val();
        var advance = $("#advance").val();
        var duration = $("#duration").val();
        var minimum_advance = $("#min_advance_input").val();
        var minimum_advance = parseInt(minimum_advance);


        if (advance == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Advance");
            $("#advance").focus();
            return false;
        } else if (minimum_advance == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Minimum Advance");
            $("#minimum_advance").focus();
            return false;
        } else if (advance < minimum_advance) {
            alert("Please enter a correct advance payment amount!");
            return false;
        } else if (name == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Customer Name");
            $("#name").focus();
            return false;
        } else if (id_no == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Customer ID No");
            $("#id_no").focus();
            return false;
        } else if (contact_no == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Customer Contact No");
            $("#contact_no").focus();
            return false;
        } else if (zone == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Zone");
            $("#zone").focus();
            return false;
        } else if (team_name == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Team Name");
            $("#team_name").focus();
            return false;
        } else if (staff_referral == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Fill Staff Referral");
            $("#staff_referral").focus();
            return false;
        } else if (g_name == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter guarantors Name");
            $("#g_name").focus();
            return false;
        } else if (g_contact == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter guarantors Contact number");
            $("#g_contact").focus();
            return false;
        } else if (g_id == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter guarantors ID Card Number");
            $("#g_id").focus();
            return false;
        } else if (at_name == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter alternative customer Name");
            $("#alternative_name").focus();
            return false;
        } else if (at_contact == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter alternative customer Contact number");
            $("#alternative_contact").focus();
            return false;
        } else if (at_id == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter alternative customer ID Card Number");
            $("#alternative_id").focus();
            return false;
        } else if (at_relationship == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter alternative customer Relationship");
            $("#alternative_relationship").focus();
            return false;
        } else if (product == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please Select Product");
            return false;
        } else if (advance == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter Advance Payment");
            $("#advance").focus();
            return false;
        } else if (duration == "") {
            alert("Hey <?php echo $_SESSION['staffname']; ?>, Please enter Duration of Insallment");
            $("#duration").focus();
            return false;
        } else {
            return true;
        }
    }
</script>