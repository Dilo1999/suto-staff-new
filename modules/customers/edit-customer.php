<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <?php

    if (isset($_GET['id'])) {

        $memQuery = "SELECT mem.*,         
        modl.model_name, modl.built_year as model_year, modl.color as model_color, 
        mempro.member_product_id, 
        loc.name as locationName, 
        staff.fullname as staffname, 
        cop.financer_name, 
        pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
        FROM members as mem
        LEFT JOIN models as modl on mem.model_id = modl.model_id
        LEFT JOIN member_products as mempro on mem.id = mempro.member_id
        LEFT JOIN products as pro on mempro.product_id = pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
        LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
        WHERE mem.id=:member_id";

        $memSql = $db->prepare($memQuery);
        $memSql->execute(array(':member_id' => $_GET['id']));
        $memberRowsCount = $memSql->rowCount();
        if ($memberRowsCount == 0) {
            echo "<div class='alert-box alert'>Customer Not Found</div>";
        } else {

            if (isset($_POST['submit'])) {

                $type = $_POST['type'];
                $sale_type = $_POST['sale_type'];
                $status = $_POST['status'];

                $id_no = $_POST['id_no'];
                $fullname = $_POST['fullname'];
                $contact_no = $_POST['contact_no'];
                $address = $_POST['address'];

                $alternative_id = $_POST['alternative_id'];
                $alternative_name = $_POST['alternative_name'];
                $alternative_contact = $_POST['alternative_contact'];
                $alternative_relationship = $_POST['alternative_relationship'];

                $guarantor_id = $sale_type == 'installment' ? $_POST['guarantor_id'] : NULL;
                $guarantor_name = $sale_type == 'installment' ? $_POST['guarantor_name'] : NULL;
                $guarantor_contact = $sale_type == 'installment' ? $_POST['guarantor_contact'] : NULL;
                $guarantor_address = $sale_type == 'installment' ? $_POST['guarantor_address'] : NULL;

                $zone = $_POST['zone'];
                $island = $_POST['island'];

                $team_name = $_POST['team_name'];
                $staff_referral = $_POST['staff_referral'];

                $ijara_plan_id = $sale_type == 'installment'
                    ? ((empty($_POST['ijara_plan_id']) || (int) $_POST['ijara_plan_id'] == 0) ? NULL : (int) $_POST['ijara_plan_id'])
                    : NULL;

                if ($sale_type == 'installment' && is_null($ijara_plan_id)) {
                    echo "<div class='alert-box alert'>PLEASE CHOOSE AN IJARA PLAN BEFORE SAVING...!</div>";
                    echo "<script>window.history.go(-1);</script>";
                    return;
                }

                $updateQuery = "UPDATE members SET type=:type, sale_type=:sale_type, status=:status, id_no=:id_no, fullname=:fullname, contact_no=:contact_no, address=:address,
                alternative_id=:alternative_id, alternative_name=:alternative_name, alternative_contact=:alternative_contact, alternative_relationship=:alternative_relationship,
                guarantor_id=:guarantor_id, guarantor_name=:guarantor_name, guarantor_contact=:guarantor_contact, guarantor_address=:guarantor_address,
                zone=:zone, island=:island,
                team_name=:team_name, staff_referral=:staff_referral,
                ijara_plan_id=:ijara_plan_id
                WHERE id=:member_id LIMIT 1";

                $updateSql = $db->prepare($updateQuery);
                $updateSql->execute(array(
                    ':type' => $type,
                    ':sale_type' => $sale_type,
                    ':status' => $status,

                    ':id_no' => $id_no,
                    ':fullname' => $fullname,
                    ':contact_no' => $contact_no,
                    ':address' => $address,

                    ':alternative_id' => $alternative_id,
                    ':alternative_name' => $alternative_name,
                    ':alternative_contact' => $alternative_contact,
                    ':alternative_relationship' => $alternative_relationship,

                    ':guarantor_id' => $guarantor_id,
                    ':guarantor_name' => $guarantor_name,
                    ':guarantor_contact' =>  $guarantor_contact,
                    ':guarantor_address' =>  $guarantor_address,

                    ':zone' => $zone,
                    ':island' => $island,

                    ':team_name' => $team_name,
                    ':staff_referral' => $staff_referral,

                    ':ijara_plan_id' => $ijara_plan_id,

                    ':member_id' => $_GET['id']
                ));

                echo "<div class='alert-box success'>Customer details modfied successfully</div>";
                echo "<script>window.history.go(-2);</script>";
            }

            $memberRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($memberRows as $memberRows) {
    ?>
                <h3 style="text-transform: capitalize;">Edit Customer [ CUS-<?php echo sprintf("%06d", $_GET['id']); ?> ][ <?php echo "{$memberRows['type']}-{$memberRows['sale_type']}"; ?> ][ <?php echo "{$memberRows['status']}"; ?> ]</h3>

                <form action="" method="post" onsubmit="return validateForm();">
                    <input type="hidden" name="type" id="type" value="<?php echo $memberRows['type']; ?>">
                    <input type="hidden" name="sale_type" id="sale_type" value="<?php echo $memberRows['sale_type']; ?>">
                    <input type="hidden" name="status" id="status" value="<?php echo $memberRows['status']; ?>">
                    <input type="hidden" name="product_id" id="product_id" value="<?php echo $memberRows['product_id']; ?>">
                    <div class='large-12 columns' id="info-box"></div>

                    <fieldset class="large-12 panel columns">
                        <legend>BOOKING DETAILS</legend>
                        <spn>Booked Date : <?php echo $memberRows['booked_date']; ?></spn><br>
                        <spn>Type : <?php echo $memberRows['type']; ?></spn><br>
                        <spn>Sub-Type : <?php echo $memberRows['sale_type']; ?></spn><br>
                        <spn>Booked By : <?php echo $memberRows['staffname']; ?></spn><br>
                    </fieldset>

                    <?php

                    if ($memberRows['sale_type'] == 'installment') {
                    ?>
                        <fieldset class="large-4 panel columns" style="color: blue;">
                            <legend style="text-transform: uppercase;">CUSTOMER INFO:</legend>

                            <div class="large-12 columns">
                                <label for="">Full Name:</label>
                                <input type="text" name="fullname" id="fullname" value="<?php echo $memberRows['fullname']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">ID Card No:</label>
                                <input type="text" name="id_no" id="id_no" value="<?php echo $memberRows['id_no']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">Contact No</label>
                                <input type="text" name="contact_no" id="contact_no" value="<?php echo $memberRows['contact_no']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Address:</label>
                                <input type="text" name="address" id="address" value="<?php echo $memberRows['address']; ?>">
                            </div>
                        </fieldset>

                        <fieldset class="large-4 panel columns" style="color: blue;">
                            <legend>ALTERNATIVE INFO:</legend>
                            <div class="large-12 columns">
                                <label for="">Full Name:</label>
                                <input type="text" name="alternative_name" id="alternative_name" value="<?php echo $memberRows['alternative_name']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">ID Card No:</label>
                                <input type="text" name="alternative_id" id="alternative_id" value="<?php echo $memberRows['alternative_id']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">Contact #:</label>
                                <input type="text" name="alternative_contact" id="alternative_contact" value="<?php echo $memberRows['alternative_contact']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Relationship:</label>
                                <input type="text" name="alternative_relationship" id="alternative_relationship" value="<?php echo $memberRows['alternative_relationship']; ?>">
                            </div>
                        </fieldset>

                        <fieldset class="large-4 panel columns" style="color: blue;">
                            <legend>GURANTOR INFO:</legend>

                            <div class="large-12 columns">
                                <label for="">Full Name:</label>
                                <input type="text" name="guarantor_name" id="guarantor_name" value="<?php echo $memberRows['guarantor_name']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">ID Card No:</label>
                                <input type="text" name="guarantor_id" id="guarantor_id" value="<?php echo $memberRows['guarantor_id']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">Contact #:</label>
                                <input type="text" name="guarantor_contact" id="guarantor_contact" value="<?php echo $memberRows['guarantor_contact']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Address:</label>
                                <input type="text" name="guarantor_address" id="guarantor_address" value="<?php echo $memberRows['guarantor_address']; ?>">
                            </div>
                        </fieldset>

                        <fieldset class="large-6 panel columns" style="color: blue;">
                            <legend>TEAM/REFERRAL/BOOKING INFO:</legend>

                            <div class="large-12 columns">
                                <label>Team</label>
                                <select name='team_name' id='team_name'>
                                    <option value="">--- Select Team ---</option>
                                    <?php
                                    $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
                                    $locationsSql = $db->prepare($locationsQuery);
                                    $locationsSql->execute();
                                    $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($locationsRows as $locationsRows) {
                                        if ($locationsRows['name'] == $memberRows['team_name']) {
                                            echo "<option value='{$locationsRows['name']}' selected>{$locationsRows['name']}</option>";
                                        } else {
                                            echo "<option value='{$locationsRows['name']}'>{$locationsRows['name']}</option>";
                                        }
                                    }
                                    ?>
                                </select>
                                <br>
                            </div>

                            <div class="large-12 columns">
                                <label>Referral</label>
                                <select name='staff_referral' id='staff_referral'>
                                    <option value="">--- Select Referral ---</option>
                                    <?php
                                    $staffQuery = "SELECT * FROM sales_staff ORDER BY fullname ASC";
                                    $staffSql = $db->prepare($staffQuery);
                                    $staffSql->execute();
                                    $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($staffRows as $staffRows) {
                                        if ($staffRows['fullname'] == $memberRows['staff_referral']) {
                                            echo "<option value='{$staffRows['fullname']}' selected>{$staffRows['fullname']}</option>";
                                        } else {
                                            echo "<option value='{$staffRows['fullname']}'>{$staffRows['fullname']}</option>";
                                        }
                                    }
                                    ?>
                                </select>
                                <br>
                            </div>

                            <div class="large-12 columns">
                                <label>Ijara Plan <span style="color:red;">*</span></label>
                                <select name='ijara_plan_id' id='ijara_plan_id'>
                                    <option value="0">--- Choose Ijara Plan ---</option>
                                    <?php
                                    $planQuery = "SELECT plan_id, name FROM ijara_plans WHERE status='active' ORDER BY plan_id ASC";
                                    $planSql = $db->prepare($planQuery);
                                    $planSql->execute();
                                    $planRows = $planSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($planRows as $planRow) {
                                        $selected = ($memberRows['ijara_plan_id'] == $planRow['plan_id']) ? 'selected' : '';
                                        echo "<option value='" . $planRow['plan_id'] . "' {$selected}>" . htmlspecialchars($planRow['name']) . "</option>";
                                    }
                                    ?>
                                </select>
                                <br>
                            </div>

                        </fieldset>

                        <fieldset class="large-6 panel columns" style="color: blue;">
                            <legend>ZONE/ISLAND INFO:</legend>
                            <div class="large-12 columns">
                                <label for="">Zone:</label>
                                <input type="text" name="zone" id="zone" value="<?php echo $memberRows['zone']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Island:</label>
                                <input type="text" name="island" id="island" value="<?php echo $memberRows['island']; ?>">
                            </div>
                        </fieldset>

                    <?php
                    } else {
                    ?>
                        <fieldset class="large-6 panel columns" style="color: blue;">
                            <legend style="text-transform: uppercase;">CUSTOMER INFO:</legend>

                            <div class="large-12 columns">
                                <label for="">Full Name:</label>
                                <input type="text" name="fullname" id="fullname" value="<?php echo $memberRows['fullname']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">ID Card No:</label>
                                <input type="text" name="id_no" id="id_no" value="<?php echo $memberRows['id_no']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">Contact No</label>
                                <input type="text" name="contact_no" id="contact_no" value="<?php echo $memberRows['contact_no']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Address:</label>
                                <input type="text" name="address" id="address" value="<?php echo $memberRows['address']; ?>">
                            </div>
                        </fieldset>

                        <fieldset class="large-6 panel columns" style="color: blue;">
                            <legend>ALTERNATIVE INFO:</legend>
                            <div class="large-12 columns">
                                <label for="">Full Name:</label>
                                <input type="text" name="alternative_name" id="alternative_name" value="<?php echo $memberRows['alternative_name']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">ID Card No:</label>
                                <input type="text" name="alternative_id" id="alternative_id" value="<?php echo $memberRows['alternative_id']; ?>">
                            </div>
                            <div class="large-6 columns">
                                <label for="">Contact #:</label>
                                <input type="text" name="alternative_contact" id="alternative_contact" value="<?php echo $memberRows['alternative_contact']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Relationship:</label>
                                <input type="text" name="alternative_relationship" id="alternative_relationship" value="<?php echo $memberRows['alternative_relationship']; ?>">
                            </div>

                        </fieldset>

                        <fieldset class="large-6 panel columns" style="color: blue;">
                            <legend>TEAM/REFERRAL/BOOKING INFO:</legend>

                            <div class="large-12 columns">
                                <label>Team</label>
                                <select name='team_name' id='team_name'>
                                    <option value="">--- Select Team ---</option>
                                    <?php
                                    $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
                                    $locationsSql = $db->prepare($locationsQuery);
                                    $locationsSql->execute();
                                    $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($locationsRows as $locationsRows) {
                                        if ($locationsRows['name'] == $memberRows['team_name']) {
                                            echo "<option value='{$locationsRows['name']}' selected>{$locationsRows['name']}</option>";
                                        } else {
                                            echo "<option value='{$locationsRows['name']}'>{$locationsRows['name']}</option>";
                                        }
                                    }
                                    ?>
                                </select>
                                <br>
                            </div>

                            <div class="large-12 columns">
                                <label>Referral</label>
                                <select name='staff_referral' id='staff_referral'>
                                    <option value="">--- Select Referral ---</option>
                                    <?php
                                    $staffQuery = "SELECT * FROM sales_staff WHERE status = '1' ORDER BY fullname ASC";
                                    $staffSql = $db->prepare($staffQuery);
                                    $staffSql->execute();
                                    $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($staffRows as $staffRows) {
                                        if ($staffRows['fullname'] == $memberRows['staff_referral']) {
                                            echo "<option value='{$staffRows['fullname']}' selected>{$staffRows['fullname']}</option>";
                                        } else {
                                            echo "<option value='{$staffRows['fullname']}'>{$staffRows['fullname']}</option>";
                                        }
                                    }
                                    ?>
                                </select>
                                <br>
                            </div>
                        </fieldset>

                        <fieldset class="large-6 panel columns" style="color: blue;">
                            <legend>ZONE/ISLAND INFO:</legend>
                            <div class="large-12 columns">
                                <label for="">Zone:</label>
                                <input type="text" name="zone" id="zone" value="<?php echo $memberRows['zone']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Island:</label>
                                <input type="text" name="island" id="island" value="<?php echo $memberRows['island']; ?>">
                            </div>
                        </fieldset>
                    <?php
                    }
                    ?>
                    <div class="large-12 panel columns">
                        <div class="alert-box info radius">Modified By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"><?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                        <button type='submit' name='submit' class='button highlight radius'>Change</button>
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
        var type = $("#type").val();
        var sale_type = $("#sale_type").val();
        var status = $("#status").val();

        var id_no = $("#id_no").val();
        var fullname = $("#fullname").val();
        var contact_no = $("#contact_no").val();
        var address = $("#address").val();

        var alternative_id = $('#alternative_id').val();
        var alternative_name = $("#alternative_name").val();
        var alternative_contact = $("#alternative_contact").val();
        var alternative_relationship = $("#alternative_relationship").val();

        var guarantor_id = $('#guarantor_id').val();
        var guarantor_name = $("#guarantor_name").val();
        var guarantor_contact = $("#guarantor_contact").val();
        var guarantor_address = $("#guarantor_address").val();

        var zone = $("#zone").val();
        var island = $("#island").val();
        var team_name = $("#team_name").val();
        var staff_referral = $("#staff_referral").val();
        var ijara_plan_id = $("#ijara_plan_id").val();

        if (id_no == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter id card #...!</span>");
            return false;
        } else if (fullname == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter full name...!</span>");
            return false;
        } else if (contact_no == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter contact #...!</span>");
            return false;
        } else if (address == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter address...!</span>");
            return false;
        } else if (alternative_id == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter alternative contact, id card #...!</span>");
            return false;
        } else if (alternative_name == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter alternative contact, full name...!</span>");
            return false;
        } else if (alternative_contact == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter alternative contact, contact #...!</span>");
            return false;
        } else if (alternative_relationship == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter alternative contact, relationship...!</span>");
            return false;
        } else if (sale_type == "installment" && guarantor_name == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor name...!</span>");
            return false;
        } else if (sale_type == "installment" && guarantor_id == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor id card #...!</span>");
            return false;
        } else if (sale_type == "installment" && guarantor_contact == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor contact #...!</span>");
            return false;
        } else if (sale_type == "installment" && guarantor_address == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter guarantor address...!</span>");
            return false;
        } else if (zone == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter zone...!</span>");
            return false;
        } else if (island == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter island...!</span>");
            return false;
        } else if (team_name == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select team name...!</span>");
            return false;
        } else if (staff_referral == "") {
            $("#info-box").empty().addClass("info-box").html("<span>Please select referral staff...!</span>");
            return false;
        } else if (sale_type == "installment" && (ijara_plan_id == "" || ijara_plan_id == 0)) {
            $("#info-box").empty().addClass("info-box").html("<span>Please choose an Ijara Plan...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>