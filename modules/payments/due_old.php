<div class="large-12 columns">
    <?php
    if (!defined('direct')) {
        die('Sorry page not found');
    }
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];

        $instQuery = "SELECT * FROM installments WHERE id=:installment_id LIMIT 1";
        $instSql = $db->prepare($instQuery);
        $instSql->execute(array(':installment_id' => $_GET['action']));
        $instRows = $instSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($instRows as $instRows) {

            $memQuery = "SELECT * FROM members WHERE id=:id LIMIT 1";
            $memSql = $db->prepare($memQuery);
            $memSql->execute(array(':id' => $id));
            $memCount = $memSql->rowCount();
            if ($memCount == 0) {
                echo "<div class='label alert'><h2>Sorry Customer Not Found</h2></div>";
            } else {
                $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($memRows as $memRows) {
                    echo "<h4>DUE PAYMENT FOR <a class='customer-link'>" . $memRows['fullname'] . "</a></h4>";
                }
            }

            $d1 = new DateTime('' . $instRows['next_due_date'] . '');
            $today = date("Y-m-d");
            $d2 = new DateTime($today);
            $interval = $d2->diff($d1);
            $months = $interval->format('%m months');

            $m = $interval->format('%m');
            $due = (float)$months * (float)$instRows['monthly_payment'];
            if ($due == "0") {
                $due = $instRows['monthly_payment'];
            }

            $first_payment_date = strtotime($instRows['date']);
            $first_payment_date =  date('Y-m-d', $first_payment_date);

            if (isset($_POST['submit'])) {

                $product_id = ($instRows['product_id']);
                $member_id = ($instRows['user']);
                $monthly_payment = ($instRows['monthly_payment']);
                $dueAmount = (float)number_format($_POST['dueAmount'], 2, '.', '');

                $payment_date = ($_POST['payment_date']);
                $next_due_date = ($_POST['next_due_date']);


                $method = ($_POST['method']);
                $referenceDateCheque = ($_POST['referenceDateCheque']);
                $referenceNumberCheque = ($_POST['referenceNumberCheque']);
                $referenceDateTransfer = ($_POST['referenceDateTransfer']);
                $referenceNumberTransfer = ($_POST['referenceNumberTransfer']);
                $referenceDateCorporate = ($_POST['referenceDateCorporate']);
                $referenceNumberCorporate = ($_POST['referenceNumberCorporate']);

                $referenceDate = NULL;
                $referenceNumber = NULL;

                if ($method == 'cheque') {
                    $referenceDate = $referenceDateCheque;
                    $referenceNumber = $referenceNumberCheque;
                }
                if ($method == 'banktransfer') {
                    $referenceDate = $referenceDateTransfer;
                    $referenceNumber = $referenceNumberTransfer;
                }
                if ($method == 'corporate') {
                    $referenceDate = $referenceDateCorporate;
                    $referenceNumber = $referenceNumberCorporate;
                }
                if ($m == 0) {
                    $m = "1";
                    $monthly_payment = $dueAmount;
                } else {
                    $monthly_payment = $dueAmount / $m;
                }
                $balance = (float)$instRows['balance'] - (float)$_POST['dueAmount'];

                $master_type = 'normal';

                try {

                    $x = (float)($dueAmount);

                    echo "payment_date : $payment_date<br/>";
                    echo "next_due_date : $next_due_date<br/>";

                    $sql = "INSERT into payment_master(product, user, referenceDate,referenceNumber,agent_id,taken_by, type, method,payment_date,installment_id,amount, balance) 
                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by, :type, :method,:payment_date,:installment_id,:amount, :balance)";

                    $q = $db->prepare($sql);
                    $q->execute(array(
                        ':product' => $product_id,
                        ':user' => $member_id,
                        ':referenceDate' => $referenceDate,
                        ':referenceNumber' => $referenceNumber,
                        ':type' =>  $master_type,
                        ':method' =>  $method,
                        ':payment_date' => $payment_date,
                        ':installment_id' => $_GET['action'],
                        ':amount' => $x,
                        ':taken_by' => $_SESSION['staff_id'],
                        ':agent_id' => $_SESSION['agent_id'],
                        ':balance' => $balance
                    ));
                    $payment_master_id = $db->lastInsertId();

                    do {

                        $balancePay = "SELECT * FROM payments WHERE product=:product AND user=:user AND payment_of=:payment_of AND balance > 0";
                        $balanceSql = $db->prepare($balancePay);
                        $balanceSql->execute(array(
                            ':product' => $product_id,
                            ':user' => $member_id,
                            ':payment_of' => $next_due_date
                        ));

                        $balanceCount = $balanceSql->rowCount();
                        echo "balanceCount : $balanceCount<br/>";

                        if ($balanceCount > 0) {

                            $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($balanceRows as $balanceRows) {
                                $m_balance = (float)($balanceRows['balance']);

                                if ($x >= $m_balance) {
                                    echo "can_pay_monthly_balance : $m_balance<br/>";

                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                    $q = $db->prepare($sql);
                                    $q->execute(array(
                                        ':product' => $product_id,
                                        ':user' => $member_id,
                                        ':referenceDate' => $referenceDate,
                                        ':referenceNumber' => $referenceNumber,
                                        ':payment_of' => $next_due_date,
                                        ':method' =>  $method,
                                        ':payment_date' => $payment_date,
                                        ':installment_id' => $instRows['id'],
                                        ':amount' => (float)$m_balance,
                                        ':type' => 'installment',
                                        ':balance' => 0,
                                        ':taken_by' => $_SESSION['staff_id'],
                                        ':agent_id' => $_SESSION['agent_id'],
                                        ':payment_master_id' => $payment_master_id
                                    ));

                                    $x -= $m_balance;

                                    $old_due_date =  strtotime("+1 months", strtotime($next_due_date));
                                    $next_due_date = date('Y-m-d H:i:s', $old_due_date);
                                } else {

                                    echo "cannot_pay_monthly_balance : $x<br/>";

                                    $m_balance = (float)($balanceRows['balance']);
                                    $m_due = (float)($m_balance) - (float)($x);

                                    $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                    VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                    $q = $db->prepare($sql);
                                    $q->execute(array(
                                        ':product' => $product_id,
                                        ':user' => $member_id,
                                        ':referenceDate' => $referenceDate,
                                        ':referenceNumber' => $referenceNumber,
                                        ':payment_of' => $next_due_date,
                                        ':method' =>  $method,
                                        ':payment_date' => $payment_date,
                                        ':installment_id' => $instRows['id'],
                                        ':amount' => (float)$x,
                                        ':type' => 'installment',
                                        ':balance' => (float)$m_due,
                                        ':taken_by' => $_SESSION['staff_id'],
                                        ':agent_id' => $_SESSION['agent_id'],
                                        ':payment_master_id' => $payment_master_id
                                    ));
                                    $x -= $x;
                                }
                            }
                        } else {
                            $m_payment = (float)($monthly_payment);

                            if ($x >= $m_payment) {
                                echo "can_pay_monthly : $m_payment<br/>";

                                $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                $q = $db->prepare($sql);
                                $q->execute(array(
                                    ':product' => $product_id,
                                    ':user' => $member_id,
                                    ':referenceDate' => $referenceDate,
                                    ':referenceNumber' => $referenceNumber,
                                    ':payment_of' => $next_due_date,
                                    ':method' =>  $method,
                                    ':payment_date' => $payment_date,
                                    ':installment_id' => $instRows['id'],
                                    ':amount' => (float)$m_payment,
                                    ':type' => 'installment',
                                    ':balance' => 0,
                                    ':taken_by' => $_SESSION['staff_id'],
                                    ':agent_id' => $_SESSION['agent_id'],
                                    ':payment_master_id' => $payment_master_id
                                ));

                                $x -= $m_payment;

                                $old_due_date =  strtotime("+1 months", strtotime($next_due_date));
                                $next_due_date = date('Y-m-d H:i:s', $old_due_date);
                            } else {
                                echo "cannot_pay_monthly : $x<br/>";
                                $m_balance = (float)($monthly_payment) - (float)($x);

                                $sql = "INSERT into payments(product, user, referenceDate,referenceNumber,agent_id,taken_by,payment_of,method,payment_date,installment_id,amount,type,balance, payment_master_id) 
                                VALUES(:product, :user, :referenceDate,:referenceNumber,:agent_id,:taken_by,:payment_of,:method,:payment_date,:installment_id,:amount,:type,:balance, :payment_master_id)";
                                $q = $db->prepare($sql);
                                $q->execute(array(
                                    ':product' => $product_id,
                                    ':user' => $member_id,
                                    ':referenceDate' => $referenceDate,
                                    ':referenceNumber' => $referenceNumber,
                                    ':payment_of' => $next_due_date,
                                    ':method' =>  $method,
                                    ':payment_date' => $payment_date,
                                    ':installment_id' => $instRows['id'],
                                    ':amount' => (float)$x,
                                    ':type' => 'installment',
                                    ':balance' => (float)$m_balance,
                                    ':taken_by' => $_SESSION['staff_id'],
                                    ':agent_id' => $_SESSION['agent_id'],
                                    ':payment_master_id' => $payment_master_id
                                ));
                                $x -= $x;
                            }
                        }
                        echo "access : $x<br/>";
                    } while ($x > 0);

                    $sql = "UPDATE installments SET balance=:balance, next_due_date=:next_due_date WHERE id=:installment";
                    $q = $db->prepare($sql);
                    $q->execute(array(
                        ':balance' => $balance,
                        ':next_due_date' => $next_due_date,
                        ':installment' => $instRows['id']
                    ));

                    // $sql = "SELECT * FROM payments ORDER by id DESC LIMIT 1";
                    // $q = $db->prepare($sql);
                    // $q->execute();
                    // $row = $q->fetchAll(PDO::FETCH_ASSOC);
                    // foreach ($row as $row) {
                    //     echo "<script>window.location='" . $siteurl . "modules/reports/reciept.php?id=" . $row['id'] . "';</script>";
                    //     echo "<div id='successp' class='alert-box success'>Payment Processed</div>";
                    //     echo "<a class='button large radius' href='" . $siteurl . "modules/reports/reciept.php?id=" . $row['id'] . "'>Print Reciept</a>";
                    // }

                    // echo "<div class='alert-box success'>Paid Successfully</div>";
                    // echo "<script>window.history.go(-2);</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }



                // for ($x = 1; $x <= $m; $x++) {                       

                //     echo "payment_date : $payment_date<br/>";                                         
                //     echo "next_due_date : $next_due_date<br/>";    

                //     $balance = $instRows['balance'];                    
                //     $balance = $due - $balance;                    
                //     $monthly_payment_date =  strtotime("+".$x." months", strtotime($first_payment_date));                    
                //     $monthly_payment_date =  date('Y-m-d', $monthly_payment_date);                    

                //     $due -= $monthly_payment;   
                //     echo "monthly_payment : $monthly_payment<br/>";    
                //     echo "dueAmount : $dueAmount<br/>";    
                //     echo "due : $due<br/>"; 
                //     echo "balance : $balance<br/>";                  
                // }                
            }
    ?>

            <div class="large-12 columns panel callout">
                <form action="#successp" method="post" onsubmit="return checkPaymentForm();">
                    <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">

                    <div class="large-12 panel columns">
                        <div class="large-12 columns">
                            <span class="alert label">Due Amount/<?php echo $months; ?>:</span>
                            <input type="text" name="dueAmount" id="dueAmount" value="<?php echo $due; ?>">
                        </div>

                        <div class="large-6 columns">
                            <span class="info label">Due Date For This Payment:</span>
                            <input type="text" readonly="true" value="<?php echo $instRows['next_due_date']; ?>">
                        </div>

                        <div class="large-6 columns">
                            <span class="info label">Next Due Date:</span>
                            <input type="text" readonly="true" name="next_due_date" id="next_due_date" value="<?php $date = strtotime("+1 months", strtotime($instRows['next_due_date']));
                                                                                                                echo date('Y-m-d', $date); ?>">
                        </div>

                        <div class="large-12 columns">
                            <span class="info label">Payment Date:</span>
                            <input type="text" name="payment_date" id="payment_date">
                        </div>

                        <div class="large-12 columns">
                            <span class="info label">Payment Method:</span>
                            <select name="method" id="method">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="card">Card</option>
                                <option value="banktransfer">Bank Transfer</option>
                                <option value="corporate">Corporate</option>
                                <option value="exchange">Exchange</option>
                            </select>

                            <div id="chequeDiv" style="display:none;">
                                <br>
                                <label for="">Cheque #:</label>
                                <input type="text" name="referenceNumberCheque" id="referenceNumberCheque">
                                <label for="">Cheque Date:</label>
                                <input type="text" name="referenceDateCheque" id="referenceDateCheque">
                                <hr>
                                <span style="color:red; font-size:small">Note: Plesae enter the correct cheque date, number and
                                    bank, that shows in cheque leaf...!</span>
                            </div>

                            <div id="banktransferDiv" style="display:none;">
                                <br>
                                <label for="">BLAZ #:</label>
                                <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer">
                                <label for="">Slip Date:</label>
                                <input type="text" name="referenceDateTransfer" id="referenceDateTransfer">
                                <hr>
                                <span style="color:red; font-size:small">Note: Plesae enter the correct slip date and BLAZ
                                    number, that shows in transfer slip...!</span>
                            </div>

                            <div id="corporateDiv" style="display:none;">
                                <br>
                                <label for="">Deal #:</label>
                                <input type="text" name="referenceNumberCorporate" id="referenceNumberCorporate">
                                <label for="">Deal Date:</label>
                                <input type="text" name="referenceDateCorporate" id="referenceDateCorporate">
                                <hr>
                                <span style="color:red; font-size:small">Note: Plesae enter the correct payment advice date and
                                    DEAL, that shows in paymeny advice...!</span>
                            </div>
                        </div>

                        <div class="large-12 columns">
                            <div class="panel" id="info-box"></div>
                            <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>,
                                certify that the above information is true and correct</div>
                            <button name="submit" id="sbtn" class="success button">Pay</button>
                        </div>
                </form>
            </div>
    <?php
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
    $(function() {
        $('*[name=payment_date]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=referenceDateCheque]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=referenceDateTransfer]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });
        $('*[name=referenceDateCorporate]').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD hh:mm",
            maxDate: new Date()
        });

        $('#dueAmount').mask("###0.00", {
            reverse: true
        });
    });

    function checkcashform() {
        var dueAmount = Number($("#dueAmount").val());

        var method = $("#method").val();
        var referenceNumberCheque = $("#referenceNumberCheque").val();
        var referenceDateCheque = $("#referenceDateCheque").val();
        var referenceNumberTransfer = $("#referenceNumberTransfer").val();
        var referenceDateTransfer = $("#referenceDateTransfer").val();
        var referenceNumberCorporate = $("#referenceNumberCorporate").val();
        var referenceDateCorporate = $("#referenceDateCorporate").val();

        if (dueAmount == "" || dueAmount == 0) {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter due amount...!</span>");
            return false;
        } else if (method == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please select payment method...!</span>");
            return false;
        } else if (method == "cheque" && referenceNumberCheque == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter cheque #...!</span>");
            return false;
        } else if (method == "cheque" && referenceDateCheque == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter cheque date...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceNumberTransfer == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter slip #...!</span>");
            return false;
        } else if (method == "banktransfer" && referenceDateTransfer == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter slip date...!</span>");
            return false;
        } else if (method == "corporate" && referenceNumberCorporate == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter deal #...!</span>");
            return false;
        } else if (method == "corporate" && referenceDateCorporate == "") {
            $("#info-box").empty().addClass("info-box").html(
                "<span>Please enter deal date...!</span>");
            return false;
        } else {
            return true;
        }
    }

    $('.customer-link').jBox('Modal', {
        ajax: '<?php echo $siteurl; ?>api.php?type=customer',
        data: 'id=<?php echo $_GET['id']; ?>',
        position: {
            x: 'center',
            y: 'center'
        },
        reload: true
    });

    $("#vow").click(function() {
        $("#sbtn").show();
    });

    $("#method").on('change', function() {
        $("#chequeDiv").hide();
        $("#banktransferDiv").hide();
        $("#corporateDiv").hide();

        var method = $(this).val();
        if (method == 'cheque') {
            $("#chequeDiv").show();
        }
        if (method == 'banktransfer') {
            $("#banktransferDiv").show();
        }
        if (method == 'corporate') {
            $("#corporateDiv").show();
        }
    });
</script>