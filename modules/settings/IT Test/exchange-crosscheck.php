<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="large-12 columns">

    <div class="large-12 panel columns">
        <form action="" method="post">
            <div class="large-2 columns">
                <label for="">From Date:</label>
                <input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('y-m-d'); ?>">
                <label for="">To Date:</label>
                <input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('y-m-d'); ?>">
            </div>

            <div class="large-2 columns">
                <button name="submit" class="button small warning" type="submit">Cross Check</button>
                <button class="button highlight radius" onclick="history.go(-2)">Back</button>
            </div>

        </form>
    </div>

    <?php
    if (isset($_POST['submit'])) {

        $checkMemQuery = "SELECT * FROM members WHERE type='exchange'AND DATE(booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) ORDER BY booked_date";
        $checkMemSql = $db->prepare($checkMemQuery);
        $checkMemSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
        $checkMemCount = $checkMemSql->rowCount();
        echo "checkMemCount : {$checkMemCount}<br><br><br>";

        if ($checkMemCount > 0) {

            $checkMemRows = $checkMemSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($checkMemRows as $checkMemRows) {

                $booked_date = $checkMemRows['booked_date'];
                $sale_price = $checkMemRows['sale_price'];
                $max_discount = $checkMemRows['max_discount'];
                $special_discount = $checkMemRows['special_discount'];
                $sale_type = $checkMemRows['sale_type'];
                $balance = $sale_price - ($max_discount + $special_discount);

                echo "customer : {$checkMemRows['id_no']}<br>";
                echo "sale_price : {$sale_price}<br>";
                echo "max_discount : {$max_discount}<br>";
                echo "special_discount : {$special_discount}<br>";
                echo "sale_type : {$sale_type}<br>";
                echo "balance : {$balance}<br><hr>";

                $checkPayQuery = "SELECT * FROM payment_master WHERE user=:member_id and method='exchange'";
                $checkPaySql = $db->prepare($checkPayQuery);
                $checkPaySql->execute(array(':member_id' => $checkMemRows['id']));
                $checkPayCount = $checkPaySql->rowCount();
                echo "checkPayCount : {$checkPayCount}<br><br><br>";

                echo "<hr>";
                echo "START CUSTOMER {$checkMemRows['id_no']}";
                echo "<hr>";

                if ($checkPayCount == 0) {

                    $addMasterPayQuery = "INSERT into payment_master(user, type, method, payment_date, amount, balance, taken_by, agent_id)
                    VALUES(:user, :type, :method, :payment_date, :amount, :balance, :taken_by, :agent_id)";

                    $addMasterPaySql = $db->prepare($addMasterPayQuery);
                    $addMasterPaySql->execute(array(
                        ':user' => $checkMemRows['id'],
                        ':type' => 'normal',
                        ':method' => 'exchange',
                        ':payment_date' => $booked_date,
                        ':amount' => $special_discount,
                        ':balance' => $balance,
                        ':taken_by' => $checkMemRows['registered_by'],
                        ':agent_id' => $checkMemRows['agent_id'],
                    ));
                    $payment_master_id = $db->lastInsertId();
                    echo 'Payment Master Record Added<hr>';

                    $addPayQuery = "INSERT into payments(user, method, payment_date, amount, type, balance, taken_by, agent_id, payment_master_id) 
                    VALUES(:user, :method, :payment_date, :amount, :type, :balance, :taken_by, :agent_id, :payment_master_id)";

                    $addPaySql = $db->prepare($addPayQuery);
                    $addPaySql->execute([
                        ':user' => $checkMemRows['id'],
                        ':method' =>  'exchange',
                        ':payment_date' => $booked_date,
                        ':amount' => $special_discount,
                        ':type' => $checkMemRows['sale_type'] == 'fullcash' ? 'cash' : 'first',
                        ':balance' => $balance,
                        ':taken_by' => $checkMemRows['registered_by'],
                        ':agent_id' => $checkMemRows['agent_id'],
                        ':payment_master_id' => $payment_master_id
                    ]);
                    echo 'Payment Record Added<hr>';
                }
            }
        }
    }
    ?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    $(document).ready(function() {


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
</script>