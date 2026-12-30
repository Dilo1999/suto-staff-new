<?php
if (!defined('direct')) {
    die('Sorry');
}
?>

<div class="row">
    <h3>Edit Customer Schema</h3>
    <?php

    if (isset($_GET['id'])) {

        $memQuery = "SELECT mem.*, cop.financer_name as financer_name
		FROM members as mem
		LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
		WHERE mem.id=:member_id LIMIT 1";

        $memSql = $db->prepare($memQuery);
        $memSql->execute(array(':member_id' => $_GET['id']));
        $rowsCount = $memSql->rowCount();
        if ($rowsCount == 0) {
            echo "<div class='alert-box alert'>Customer Not Found</div>";
        } else {

            if (isset($_POST['submit'])) {
                $type = $_POST['type'];
                $status = $_POST['status'];
                $sale_price = $_POST['sale_price'];
                $max_discount = $_POST['max_discount'];

                if ($type == 'cash' || $type == 'corporate') {

                    $updateMemQuery = "UPDATE members SET type=:type, sale_price=:sale_price, max_discount=:max_discount WHERE id=:member_id LIMIT 1";
                    $updateMemSql = $db->prepare($updateMemQuery);
                    $updateMemSql->execute(array(
                        ':type' => $type,
                        ':sale_price' => $sale_price,
                        ':max_discount' => $max_discount,
                        ':member_id' => $_GET['id']
                    ));
                } else {

                    $min_advance = $_POST['min_advance'];
                    $installment_duration = $_POST['installment_duration'];
                    $financial_charge = $_POST['financial_charge'];


                    if ($_POST['instCount'] > 0) {

                        $monthly_payment = $_POST['monthly_payment'];
                        $start_date = $_POST['start_date'];
                        $next_due_date = $_POST['next_due_date'];

                        $updateMemQuery = "UPDATE members SET type=:type, sale_price=:sale_price, max_discount=:max_discount, min_advance=:min_advance, installment_duration=:installment_duration, financial_charge=:financial_charge WHERE id=:member_id LIMIT 1";
                        $updateMemSql = $db->prepare($updateMemQuery);
                        $updateMemSql->execute(array(
                            ':type' => $type,
                            ':sale_price' => $sale_price,
                            ':max_discount' => $max_discount,
                            ':min_advance' => $min_advance,
                            ':installment_duration' => $installment_duration,
                            ':financial_charge' => $financial_charge,
                            ':member_id' => $_GET['id']
                        ));


                        $updateInstQuery = "UPDATE installments SET date=:start_date, next_due_date=:next_due_date, duration=:duration, monthly_payment=:monthly_payment WHERE user=:member_id LIMIT 1";
                        $updateInstSql = $db->prepare($updateInstQuery);
                        $updateInstSql->execute(array(
                            ':start_date' => $start_date,
                            ':next_due_date' => $next_due_date,
                            ':duration' => $installment_duration,
                            ':monthly_payment' => $monthly_payment,
                            ':member_id' => $_GET['id']
                        ));
                    } else {

                        $updateMemQuery = "UPDATE members SET type=:type, sale_price=:sale_price, max_discount=:max_discount, min_advance=:min_advance, installment_duration=:installment_duration, financial_charge=:financial_charge WHERE id=:member_id LIMIT 1";
                        $updateMemSql = $db->prepare($updateMemQuery);
                        $updateMemSql->execute(array(
                            ':type' => $type,
                            ':sale_price' => $sale_price,
                            ':max_discount' => $max_discount,
                            ':min_advance' => $min_advance,
                            ':installment_duration' => $installment_duration,
                            ':financial_charge' => $financial_charge,
                            ':member_id' => $_GET['id']
                        ));
                    }
                }

                 $result = crossCheckPaymentRecords($_GET['id']);            
                
                          
                echo "<div class='alert-box success'>Schema details modfied successfully</div>";
                echo "<script>window.history.go(-2);</script>";
            }

            $rows = $memSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $rows) {
    ?>
                <form action="" method="post" onsubmit="return validateForm();">
                    <input type="hidden" name="type" id="type" value="<?php echo $rows['type']; ?>">
                    <input type="hidden" name="status" id="status" value="<?php echo $rows['status']; ?>">

                    <?php
                    if ($rows['type'] == 'corporate' || $rows['type'] == 'cash') {
                    ?>
                        <fieldset class="large-8 panel columns" style="color: blue;">
                            <legend style="text-transform: uppercase;">SCHEMA INFO: (<?php echo $rows['type']; ?>)
                                (<?php echo $rows['status']; ?>)</legend>

                            <div class="large-12 columns">
                                <label for="">Sale Price:</label>
                                <input type="text" name="sale_price" id="sale_price" value="<?php echo $rows['sale_price']; ?>">
                            </div>
                            <div class="large-12 columns">
                                <label for="">Max Discount:</label>
                                <input type="text" name="max_discount" id="max_discount" value="<?php echo $rows['max_discount']; ?>">
                            </div>
                        </fieldset>
                        <?php
                    } else {
                        $instQuery = "SELECT * FROM installments WHERE user=:member_id LIMIT 1";
                        $instSql = $db->prepare($instQuery);
                        $instSql->execute(array(':member_id' => $_GET['id']));
                        $instCount = $instSql->rowCount();
                        echo "<input type='hidden' name='instCount' id=instCount value=" . $instCount . ">";

                        if ($instCount > 0) {
                            $instRows = $instSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($instRows as $instRows) {
                        ?>
                                <fieldset class="large-12 panel columns" style="color: blue;">
                                    <legend style="text-transform: uppercase;">SCHEMA INFO: (<?php echo $rows['type']; ?>)
                                        (<?php echo $rows['status']; ?>)</legend>

                                    <div class="large-4 columns">
                                        <label for="">Sale Price:</label>
                                        <input type="text" name="sale_price" id="sale_price" value="<?php echo $rows['sale_price']; ?>">
                                    </div>
                                    <div class="large-4 columns">
                                        <label for="">Max Discount:</label>
                                        <input type="text" name="max_discount" id="max_discount" value="<?php echo $rows['max_discount']; ?>">
                                    </div>
                                    <div class="large-4 columns">
                                        <label for="">Min Advance:</label>
                                        <input type="text" name="min_advance" id="min_advance" value="<?php echo $rows['min_advance']; ?>">
                                    </div>
                                    <hr>
                                    <div class="large-6 columns">
                                        <label for="">Duration:</label>
                                        <input type="text" name="installment_duration" id="installment_duration" value="<?php echo $rows['installment_duration']; ?>">
                                    </div>
                                    <div class="large-6 columns">
                                        <label for="">Monthly Payment:</label>
                                        <input type="text" name="monthly_payment" id="monthly_payment" value="<?php echo $instRows['monthly_payment']; ?>">
                                    </div>
                                    <hr>
                                    <div class="large-4 columns">
                                        <label for="">Start Date:</label>
                                        <input type="text" name="start_date" id="start_date" value="<?php echo $instRows['date']; ?>">
                                    </div>
                                    <div class="large-4 columns">
                                        <label for="">Next Due Date:</label>
                                        <input type="text" name="next_due_date" id="next_due_date" value="<?php echo $instRows['next_due_date']; ?>">
                                    </div>
                                    <div class="large-4 columns">
                                        <label for="">Financial Charge?:</label>
                                        <select name="financial_charge" id="financial_charge">
                                            <option value="">--- Select ----</option>
                                            <option value="yes" <?php if ($rows['financial_charge'] == "yes") {
                                                                    echo "SELECTED";
                                                                } ?>>Yes</option>
                                            <option value="no" <?php if ($rows['financial_charge'] == "no") {
                                                                    echo "SELECTED";
                                                                } ?>>No
                                            </option>
                                        </select>
                                        <br>
                                    </div>
                                </fieldset>
                            <?php
                            }
                        } else {
                            ?>
                            <fieldset class="large-12 panel columns" style="color: blue;">
                                <legend style="text-transform: uppercase;">SCHEMA INFO: (<?php echo $rows['type']; ?>)
                                    (<?php echo $rows['status']; ?>)</legend>

                                <div class="large-12 columns">
                                    <label for="">Sale Price:</label>
                                    <input type="text" name="sale_price" id="sale_price" value="<?php echo $rows['sale_price']; ?>">
                                </div>
                                <div class="large-12 columns">
                                    <label for="">Max Discount:</label>
                                    <input type="text" name="max_discount" id="max_discount" value="<?php echo $rows['max_discount']; ?>">
                                </div>
                                <div class="large-12 columns">
                                    <label for="">Min Advance:</label>
                                    <input type="text" name="min_advance" id="min_advance" value="<?php echo $rows['min_advance']; ?>">
                                </div>
                                <div class="large-12 columns">
                                    <label for="">Duration:</label>
                                    <input type="text" name="installment_duration" id="installment_duration" value="<?php echo $rows['installment_duration']; ?>">
                                </div>
                                <div class="large-12 columns">
                                    <label for="">Financial Charge?:</label>
                                    <select name="financial_charge" id="financial_charge">
                                        <option value="">--- Select ----</option>
                                        <option value="yes" <?php if ($rows['financial_charge'] == "yes") {
                                                                echo "SELECTED";
                                                            } ?>>Yes</option>
                                        <option value="no" <?php if ($rows['financial_charge'] == "no") {
                                                                echo "SELECTED";
                                                            } ?>>No
                                        </option>
                                    </select>
                                    <br>
                                </div>
                            </fieldset>
                    <?php
                        }
                    }
                    ?>
                    <div class="large-12 panel columns">
                        <div class="large-12 columns" id="info-box"></div>
                        <div class="alert-box info radius">Modified By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"><?php echo $_SESSION['staffname']; ?>, certify that the above information is
                            true and correct</div>
                        <button type='submit' name='submit' class='button highlight radius'>Change</button>
                    </div>
                </form>
    <?php
            }
        }
    }
    ?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />


<script type="text/javascript">
    $(document).ready(function() {

        $('*[name=start_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });
        $('*[name=next_due_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });

        $('#sale_price').mask("###0.00", {
            reverse: true
        });
        $('#max_discount').mask("###0.00", {
            reverse: true
        });
        $('#min_advance').mask("###0.00", {
            reverse: true
        });
        $('#monthly_payment').mask("###0.00", {
            reverse: true
        });
        // $('#balance').mask("###0.00", {
        //     reverse: true
        // });
        $('#installment_duration').mask("###0", {
            reverse: true
        });

    });
</script>