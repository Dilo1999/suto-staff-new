<?php
if (!defined('direct')) {
  die('Sorry No Direct Access');
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<div class="row">
    <div class="large-12 columns">

        <?php if (isset($_GET['id'])) {
          $id = (int) $_GET['id'];

          try {
            $memberQuery = "SELECT mem.*,
                loc.name as showroom,
                staff.fullname as staffname,
                cop.financer_name,
                modl.model_name, mempro.member_product_id,
                pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
                FROM members as mem
                LEFT JOIN models as modl on mem.model_id = modl.model_id
                LEFT JOIN member_products as mempro on mem.id = mempro.member_id
                LEFT JOIN products as pro on mempro.product_id = pro.id
                LEFT JOIN locations as loc on mem.agent_id = loc.id
                LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
                LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
                WHERE mem.id=:member_id
                LIMIT 1";

            $memberStmt = $db->prepare($memberQuery);
            $memberStmt->bindValue(':member_id', $id, PDO::PARAM_INT);
            $memberStmt->execute();
            $memberRows = $memberStmt->fetch(PDO::FETCH_ASSOC);

            if (!$memberRows) {
              echo "<div class='label alert'><h2>Sorry — Customer not found</h2></div>";
            } else {

              $expiredCustomer = false;

              $instQuery = "SELECT inst.*, pro.name as modelName, pro.engine_no, pro.color, pro.registration_number
                        FROM installments as inst
                        JOIN products as pro on inst.product_id=pro.id
                        WHERE inst.user=:member_id";
              $instSql = $db->prepare($instQuery);
              $instSql->execute([':member_id' => $memberRows['id']]);
              $instRows = $instSql->fetchAll(PDO::FETCH_ASSOC);

              foreach ($instRows as $instRows) {
                $d1 = new DateTime($memberRows['released_date']);
                $d2 = new DateTime();
                $d3 = $d1->diff($d2);
                $d4 = $d3->y * 12 + $d3->m;
                if ($d4 > $instRows['duration']) {
                  $expiredCustomer = true;
                }

                if ($expiredCustomer) {
                  echo "<h4 style='text-transform: uppercase;'><i class='fa fa-motorcycle'></i> EXPIRED CUSTOMER PAYMENT</h4>";
                } else {
                  echo "<h4 style='text-transform: uppercase;'><i class='fa fa-motorcycle'></i> ACTIVE CUSTOMER PAYMENT</h4>";
                }

                try {
                  $start_date = $instRows['date'];
                  $product_id = $instRows['product_id'];
                  $member_id = $instRows['user'];
                  $duration = $instRows['duration'];
                  $monthly_payment = $instRows['monthly_payment'];
                  $balance = $instRows['balance'];

                  $due_date = new DateTime('' . $instRows['next_due_date'] . '');
                  $today = new DateTime('' . date('Y-m-d') . '');

                  if ($today > $due_date) {
                    $interval = $today->diff($due_date);
                    $months = $interval->format('%m');
                  } else {
                    $months = 0;
                  }
                  $due = (float) $months * (float) $monthly_payment;
                  // echo "due : $due<br/>";

                  $balancePay = 'SELECT * FROM payments WHERE user=:user AND payment_of=:payment_of AND balance > 0';
                  $balanceSql = $db->prepare($balancePay);
                  $balanceSql->execute([
                    ':user' => $member_id,
                    ':payment_of' => $instRows['next_due_date'],
                  ]);

                  $balanceCount = $balanceSql->rowCount();
                  // echo "balanceCount : $balanceCount<br/>";

                  if ($balanceCount > 0) {
                    $m_paid = 0;
                    $m_balance = 0;

                    $balanceRows = $balanceSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($balanceRows as $balanceRows) {
                      $m_paid += (float) $balanceRows['amount'];
                      $m_balance += (float) $balanceRows['balance'];
                    }
                    if ($due - $m_paid > 0) {
                      $due -= $m_paid;
                    } else {
                      $due += $m_balance;
                    }
                    // echo "m_paid : $m_paid<br/>";
                    // echo "m_balance : $m_balance<br/>";
                  }
                  // echo "due_with_old_balance : $due<br/>";
                  if ($due == 0) {
                    $amount_to_pay = $monthly_payment;
                  } else {
                    $amount_to_pay = $due;
                  }

                  //Calculate one time payment for today//
                  $s_date = new DateTime('' . $start_date . '');
                  $t_date = new DateTime('' . date('Y-m-d') . '');
                  $o_interval = $t_date->diff($s_date);
                  $o_months = $o_interval->format('%y') * 12 + $o_interval->format('%m') + 1;

                  $sale_price = (float) $memberRows['sale_price'];
                  $max_discount = (float) $memberRows['max_discount'];

                  $firstPayQuery = "SELECT sum(amount) as amount FROM payments
							    WHERE (type='first' OR type='bookingfee' OR type='additionaladvance') AND user=:member_id
							    LIMIT 1";

                  $firstPaySql = $db->prepare($firstPayQuery);
                  $firstPaySql->execute([':member_id' => $id]);
                  $firstPayTotal = (float) $firstPaySql->fetch(PDO::FETCH_OBJ)->amount;

                  $after_discount = $sale_price - $max_discount;
                  $subTotal = $after_discount - $firstPayTotal;
                  $installmentCharge = 0;

                  if ($memberRows['financial_charge'] == 'yes') {
                    $installmentCharge = $subTotal * 0.025;
                  }
                  $totalInstallmentCharge = $installmentCharge * $o_months;
                  $finalPrice = $totalInstallmentCharge + $subTotal;

                  $monthlyPaymentFinal = $finalPrice / $o_months;
                  $o_installmentTotal = (float) $o_months * (float) $monthlyPaymentFinal;

                  $installmentPayQuery = "SELECT sum(amount) as amount FROM payments
							    WHERE type='installment' AND user=:member_id
							    LIMIT 1";

                  $installmentPaySql = $db->prepare($installmentPayQuery);
                  $installmentPaySql->execute([':member_id' => $id]);
                  $installmentPayTotal = (float) $installmentPaySql->fetch(PDO::FETCH_OBJ)->amount;

                  $o_pay_balance = $o_installmentTotal - $installmentPayTotal;
                  ?>
                                <div class="row panel">
                                      <div class="col-sm-4">
                                          <div class="card">
                                              <div class="card-body">
                                                  <h5 class="card-title">CUSTOMER DETAILS</h5>
                                                  <span style='font-size: x-small;'>Name : <b><?php echo $memberRows['fullname']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>ID Card # : <b><?php echo $memberRows['id_no']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Contact # :<b><?php echo $memberRows['contact_no']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Address :<b><?php echo $memberRows['address']; ?></b></span>
                                              </div>
                                          </div>
                                      </div>
                                      <div class="col-sm-4">
                                          <div class="card">
                                              <div class="card-body">
                                                  <h5 class="card-title">PRODUCT DETAILS</h5>
                                                  <span style='font-size: x-small;'>Model : <b><?php echo $instRows['modelName']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Engine # : <b><?php echo $instRows['engine_no']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Color : <b><?php echo $instRows['color']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Reg. # : <b><?php echo $instRows['registration_number']; ?></b></span>
                                              </div>
                                          </div>
                                      </div>
                                      <div class="col-sm-4">
                                          <div class="card">
                                              <div class="card-body">
                                                  <h5 class="card-title">SCHEMA DETAILS</h5>
                                                  <span style='font-size: x-small;'>Started Date : <b><?php echo $instRows['date']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Monthly Payment : <b><?php echo $monthly_payment; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Duration : <b><?php echo $duration; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Balance : <b style="color: red; font-size: 18px;"><?php echo number_format($balance, 2); ?></b></span>
                                              </div>
                                          </div>
                                      </div>

                                      <div class="col-sm-6">
                                          <div class="card">
                                              <div class="card-body">
                                                  <h5 class="card-title">DUE PAYMENT DETAILS</h5>
                                                  <span style='font-size: x-small;'>Next Due : <b><?php echo $instRows['next_due_date']; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Months : <b><?php echo $months; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Due Total : <b style="color: red; font-size: 18px;"><?php echo number_format($due, 2); ?></b></span><br>
                                                  <br>
                                              </div>
                                          </div>
                                      </div>
                                      <div class="col-sm-6">
                                          <div class="card">
                                              <div class="card-body">
                                                  <h5 class="card-title">FINAL PAYMENT DETAILS</h5>
                                                  <span style='font-size: x-small;'>Months : <b><?php echo $o_months; ?></b></span><br>
                                                  <span style='font-size: x-small;'>Installment Total : <b><?php echo number_format($o_installmentTotal, 2); ?></b></span><br>
                                                  <span style='font-size: x-small;'>Installment Paid : <b><?php echo number_format($installmentPayTotal, 2); ?></b></span><br>
                                                  <span style='font-size: x-small;'>One-Time Payment : <b style="color: green; font-size: 18px;"><?php echo number_format($o_pay_balance, 2); ?></b></span>
                                              </div>
                                          </div>
                                      </div>
                                </div>

                            <?php
                } catch (PDOException $e) {
                  echo "<div class='alert-box'>" . $e . '</div>';
                }
              }

              $_SESSION['key'] = mt_rand(1, 1000);
              ?>

                <div class="row panel">

                  <form id="paymentForm" action="" method="post" enctype="multipart/form-data" onsubmit="return validateForm();">
                      <div class='large-12 columns' id="info-box"></div>
                      <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
                      <input type="hidden" name="o_pay_balance" id="o_pay_balance" value="<?php echo $o_pay_balance; ?>">
                      <input type="hidden" name="balance" id="balance" value="<?php echo $balance; ?>">
                      <input type="hidden" name="expiredCustomer" id="expiredCustomer" value="<?php echo $expiredCustomer; ?>">
                      <input type="hidden" name="installment_id" id="installment_id" value="<?php echo $instRows['id']; ?>">
                      <input type="hidden" name="member_id" id="member_id" value="<?php echo $member_id; ?>">
                      <input type="hidden" name="monthly_payment" id="monthly_payment" value="<?php echo $monthly_payment; ?>">
                      <input type="hidden" name="installment_balance" id="installment_balance" value="<?php echo $instRows['balance']; ?>">

                      <div class="large-12 columns">
                          <div class="large-12 columns">
                            <span class="alert label">Pending Amount:</span>
                            <input type="text" name="amount" id="amount" >
                          </div>

                          <div class="large-12 columns" id="max_discount_div">
                            <div class="large-12 columns">
                              <span class="alert label">Discount:</span>
                                <input type="text" name="payment_discount" id="payment_discount" value="0">
                            </div>

                            <div class="large-12 columns">
                                <div class="alert-box info radius">Payment discount will be given with the special approvals, So please enter correct request reasson. It will be easy to the manager to approve..</div>
                            </div>

                            <div class="large-12 columns">
                              <span class="alert label">Remarks:</span>
                                <textarea id=remarks name='remarks' rows='4' cols='50'></textarea>
                            </div>
                          </div>

                          <div class="large-12 columns">
                                            <span class="alert label">Final Amount:</span>
                                            <input type="text" name="final_amount" id="final_amount" readonly="true">
                                        </div>

                                        <div class="large-6 columns">
                                            <span class="info label">Due Date For This Payment:</span>
                                            <input type="text" readonly="true" value="<?php echo $instRows['next_due_date']; ?>">
                                        </div>

                                        <div class="large-6 columns">
                                            <span class="info label">Next Due Date:</span>
                                            <input type="text" readonly="true" name="next_due_date" id="next_due_date" value="<?php echo date('Y-m-d', strtotime($instRows['next_due_date'])); ?>">
                                        </div>

                                        <div class="large-12 columns">
                                            <label for="">Method:</label>
                                            <select name="method" id="method">
                                                <option value="" selected>Select</option>
                                                <option value="cash">Cash</option>
                                                <option value="cheque">Cheque</option>
                                                <option value="card">Card</option>
                                                <option value="banktransfer">Bank Transfer</option>
                                                <option value="corporate">Corporate</option>
                                            </select>
                                            <hr>

                                            <div id="cardDiv" style="display:none;">
                                                <label for="">Reference #:</label>
                                                <input type="text" name="referenceNumberCard" id="referenceNumberCard">
                                                <hr>
                                                <span style="color:red;  font-size:x-small">Note: Plesae enter the correct reference number...!</span>
                                            </div>
                                            <div id="chequeDiv" style="display:none;">
                                                <label for="">Cheque #:</label>
                                                <input type="text" name="referenceNumberCheque" id="referenceNumberCheque">
                                                <label for="">Cheque Date:</label>
                                                <input type="text" name="referenceDateCheque" id="referenceDateCheque">
                                                <hr>
                                                <span style="color:red;  font-size:x-small">Note: Plesae enter the correct cheque date, number and bank, that shows in cheque leaf...!</span>
                                            </div>
                                            <div id="banktransferDiv" style="display:none;">
                                                <label for="">BLAZ #:</label>
                                                <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer">
                                                <label for="">Slip Date:</label>
                                                <input type="text" name="referenceDateTransfer" id="referenceDateTransfer">
                                                <label for="">Slip:</label>
                                                <input type="file" accept="image/png, image/jpeg, image/jpg" class="form-control" name="referencePathTransfer" id="referencePathTransfer">
                                                <hr>
                                                <span style="color:red; font-size:x-small">Note: Plesae enter the correct slip date and BLAZ number, that shows in transfer slip...!</span>
                                            </div>
                                            <div id="corporateDiv" style="display:none;">
                                                <label for="">Deal #:</label>
                                                <input type="text" name="referenceNumberCorporate" id="referenceNumberCorporate">
                                                <label for="">Deal Date:</label>
                                                <input type="text" name="referenceDateCorporate" id="referenceDateCorporate">
                                                <label for="">Slip:</label>
                                                <input type="file" accept="image/png, image/jpeg, image/jpg" class="form-control" name="referencePathCorporate" id="referencePathCorporate">
                                                <hr>
                                                <span style="color:red; font-size:x-small">Note: Plesae enter the correct payment advice date and DEAL, that shows in paymeny advice...!</span>
                                            </div>
                                        </div>

                                        <div class="large-12 columns">
                                          <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                                          <button name="process_payment" id="sbtn" class="success button">Process</button>
                                        </div>
                        </div>
                  </form>
                </div>
        <?php
            }
          } catch (PDOException $e) {
            echo "<div class='label alert radius'>Db Error</div>";
          }
        } ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

  $(document).ready(function() {

    $("#max_discount_div").hide();
    $('*[name=amount], *[name=payment_discount], *[name=final_amount]').mask("###0.00", { reverse: true });

    $('*[name=payment_date], *[name=referenceDateCheque], *[name=referenceDateTransfer], *[name=referenceDateCorporate]').appendDtpicker({
        current: new Date(),
        dateFormat: "YYYY-MM-DD",
        dateOnly: true,
        closeOnSelected: true,
    });

    $('*[name=referenceNumberCheque], *[name=referenceNumberTransfer], *[name=referenceNumberCorporate]').keyup(function() {
        $(this).val($(this).val().replace(/ +?/g, '').toUpperCase());
    });

    $("#method").on('change', function(){
        $("#chequeDiv,#banktransferDiv,#corporateDiv,#cardDiv").hide();

        var method = $(this).val();
        if(method=='cheque') $("#chequeDiv").show();
        if(method=='card') $("#cardDiv").show();
        if(method=='banktransfer') $("#banktransferDiv").show();
        if(method=='corporate') $("#corporateDiv").show();
    });
  });

  $('#amount').keyup(function() {
    // Parse values from PHP
    const amount = Number(this.value);
    const expiredCustomer = Number("<?php echo $expiredCustomer; ?>");
    const balance = Number(<?php echo $balance; ?>);
    const o_pay_balance = Number(<?php echo $o_pay_balance; ?>);
    const userLevel = <?php echo json_encode($_SESSION['user_level']); ?>;

    const $infoBox = $("#info-box");
    const $maxDiscountDiv = $("#max_discount_div");
    const $finalAmount = $("#final_amount");

    // Helper function to check allowed user levels
    const isPrivilegedUser = (level) => ['root', 'recovery'].includes(level);

    if (isNaN(amount)) {
        $infoBox.empty().addClass("info-box").html("<span>Invalid Number...!</span>");
        $(this).focus();
        return;
    }

    // Show max discount for privileged users when conditions match
    if (isPrivilegedUser(userLevel)) {
        if (!expiredCustomer && o_pay_balance === amount) {
            $maxDiscountDiv.show();
            $finalAmount.val(o_pay_balance);
            return;
        }
        if (expiredCustomer && balance === amount) {
            $maxDiscountDiv.show();
            $finalAmount.val(balance);
            return;
        }
    }

    // Default case
    $maxDiscountDiv.hide();
    $finalAmount.val(amount);
  });


  $('#payment_discount').keyup(function() {
    let amount = Number(this.value);
    let expiredCustomer = Number("<?php echo $expiredCustomer; ?>");
    let balance = Number("<?php echo $balance; ?>");
    let o_pay_balance = Number("<?php echo $o_pay_balance; ?>");
    let final_amount = 0;

    if (isNaN(amount)) {
      $("#info-box").empty().addClass("info-box").html("<span>Invalid Number...!</span>");
      $("#payment_discount").focus();
    } else if (!expiredCustomer) {
      final_amount = o_pay_balance - amount;
    } else {
      final_amount = balance - amount;
    }

    $("#final_amount").val(final_amount.toFixed(2));
  });


  function validateForm() {
    // original server-side vars (if available in the page)
    var expiredCustomer = Number("<?php echo $expiredCustomer; ?>");
    var balance = Number("<?php echo $balance; ?>");
    var o_pay_balance = Number("<?php echo $o_pay_balance; ?>");

    // New form IDs expected by the requested structure
    var amountStr = $('#amount').val() ? $('#amount').val().trim() : "";
    var method = $('#method').val();

    // Other fields (keep original names where appropriate)
    var final_amount = Number($("#final_amount").val());
    var payment_discount = Number($("#payment_discount").val());
    var remarks = $("#remarks").val() ? $("#remarks").val().trim() : "";

    var referenceNumberCard = $("#referenceNumberCard").val() ? $("#referenceNumberCard").val().trim() : "";
    var referenceNumberCheque = $("#referenceNumberCheque").val() ? $("#referenceNumberCheque").val().trim() : "";
    var referenceDateCheque = $("#referenceDateCheque").val() ? $("#referenceDateCheque").val().trim() : "";

    var referenceNumberTransfer = $("#referenceNumberTransfer").val() ? $("#referenceNumberTransfer").val().trim() : "";
    var referenceDateTransfer = $("#referenceDateTransfer").val() ? $("#referenceDateTransfer").val().trim() : "";

    var referenceNumberCorporate = $("#referenceNumberCorporate").val() ? $("#referenceNumberCorporate").val().trim() : "";
    var referenceDateCorporate = $("#referenceDateCorporate").val() ? $("#referenceDateCorporate").val().trim() : "";

    // parse amount
    if (amountStr === "" || isNaN(amountStr) || parseFloat(amountStr) <= 0) {
        Swal.fire({
            icon: 'error',
            title: 'Missing or invalid amount',
            text: 'Please enter a valid payment amount.'
        }).then(function() { $('#paymentAmount').focus(); });
        return false;
    }
    var amount = parseFloat(amountStr);

    // If your business rules require checking final_amount when a discount is used:
    if (payment_discount > 0 && isNaN(final_amount) ) {
        Swal.fire({
            icon: 'error',
            title: 'Final amount required',
            text: 'Please enter final amount when a payment discount is applied.'
        }).then(function() { $('#final_amount').focus(); });
        return false;
    }
    if (payment_discount > 0 && remarks === "") {
        Swal.fire({
            icon: 'error',
            title: 'Final amount discount, Remarks required',
            text: 'Please enter final amount remarks when a payment discount is applied.'
        }).then(function() { $('#final_amount').focus(); });
        return false;
    }
    if (payment_discount !== amount && (amountStr === "" || isNaN(amountStr))) {
        Swal.fire({
            icon: 'error',
            title: 'Amount missing',
            text: 'Please enter amount...!'
        }).then(function() { $('#paymentAmount').focus(); });
        return false;
    }

    if (!method) {
        Swal.fire({
            icon: 'error',
            title: 'Payment method not selected',
            text: 'Please select the payment method.'
        }).then(function() { $('#method').focus(); });
        return false;
    }

    // method-specific checks
    if (method === 'card') {
        if (referenceNumberCard === "") {
            Swal.fire({ icon: 'error', title: 'Card Reference Missing', text: 'Please Enter Card Ref. Number.' })
            .then(function(){ $('#referenceNumberCard').focus(); });
            return false;
        }
    }

    if (method === 'cheque') {
        if (referenceNumberCheque === "") {
            Swal.fire({ icon: 'error', title: 'Cheque Number Missing', text: 'Please Enter Cheque Number.' })
            .then(function(){ $('#referenceNumberCheque').focus(); });
            return false;
        }
        if (referenceDateCheque === "") {
            Swal.fire({ icon: 'error', title: 'Cheque Date Missing', text: 'Please Enter Cheque Date.' })
            .then(function(){ $('#referenceDateCheque').focus(); });
            return false;
        }
    }

    if (method === 'banktransfer') {
        if (referenceNumberTransfer === "") {
            Swal.fire({ icon: 'error', title: 'Transfer Slip Ref. Number Missing', text: 'Please Enter Transfer Slip Ref. Number.' })
            .then(function(){ $('#referenceNumberTransfer').focus(); });
            return false;
        }
        if (referenceDateTransfer === "") {
            Swal.fire({ icon: 'error', title: 'Transfer Slip Date Missing', text: 'Please Enter Transfer Slip Date.' })
            .then(function(){ $('#referenceDateTransfer').focus(); });
            return false;
        }

        var btFileInput = $('#referencePathTransfer')[0];
        if (!btFileInput || !btFileInput.files || btFileInput.files.length === 0) {
            Swal.fire({ icon: 'error', title: 'Transfer Slip Required', text: 'Please Upload The Bank Transfer Slip.' })
            .then(function(){ $('#referencePathTransfer').focus(); });
            return false;
        }

        // file extension check (only allow jpg/jpeg/png)
        var btFileName = btFileInput.value || (btFileInput.files && btFileInput.files[0] && btFileInput.files[0].name) || "";
        if (btFileName) {
            var idxDot = btFileName.lastIndexOf(".") + 1;
            var extFile = btFileName.substr(idxDot).toLowerCase();
            if (extFile !== "jpg" && extFile !== "jpeg" && extFile !== "png") {
                Swal.fire({ icon: 'error', title: 'Invalid file type', text: 'Please upload image files only; PDF files cannot be uploaded!' })
                .then(function(){ $('#referencePathTransfer').focus(); });
                return false;
            }
        }
    }

    if (method === 'corporate') {
        if (referenceNumberCorporate === "") {
            Swal.fire({ icon: 'error', title: 'Deal Number Missing', text: 'Please Enter Corporate Deal Ref. Number.' })
            .then(function(){ $('#referenceNumberCorporate').focus(); });
            return false;
        }
        if (referenceDateCorporate === "") {
            Swal.fire({ icon: 'error', title: 'Deal Date Missing', text: 'Please Enter Corporate Deal Date.' })
            .then(function(){ $('#referenceDateCorporate').focus(); });
            return false;
        }

        var corpFileInput = $('#referencePathCorporate')[0];
        if (!corpFileInput || !corpFileInput.files || corpFileInput.files.length === 0) {
            Swal.fire({ icon: 'error', title: 'Deal Slip Required', text: 'Please Upload The Corporate Slip.' })
            .then(function(){ $('#referencePathCorporate').focus(); });
            return false;
        }

        // file extension check (only allow jpg/jpeg/png)
        var corpFileName = corpFileInput.value || (corpFileInput.files && corpFileInput.files[0] && corpFileInput.files[0].name) || "";
        if (corpFileName) {
            var idxDot2 = corpFileName.lastIndexOf(".") + 1;
            var extFile2 = corpFileName.substr(idxDot2).toLowerCase();
            if (extFile2 !== "jpg" && extFile2 !== "jpeg" && extFile2 !== "png") {
                Swal.fire({ icon: 'error', title: 'Invalid file type', text: 'Please upload image files only; PDF files cannot be uploaded!' })
                .then(function(){ $('#referencePathCorporate').focus(); });
                return false;
            }
        }
    }

    // remarks required when discount applied
    if (payment_discount > 0 && remarks === "") {
        Swal.fire({ icon: 'error', title: 'Payment remarks required', text: 'Please enter payment remarks when a discount is applied.' })
        .then(function(){ $('#remarks').focus(); });
        return false;
    }

    console.log("All validations passed.");

    // All validations passed — show confirmation (user-provided function)
    // showPaymentConfirmation should handle final submit
    showPaymentConfirmation();
    return false; // keep false so caller can control submission inside showPaymentConfirmation
}


function showPaymentConfirmation() {
  console.log("Preparing payment confirmation dialog...");

    var customerInfo = {
        fullname: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(0)').text().trim(),
        id_no: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(1)').text().trim(),
        contact_no: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(2)').text().trim(),
        address: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(3)').text().trim()
    };
    var productCard = {
        model: $('.card:has(.card-title:contains("PRODUCT DETAILS")) b:eq(0)').text().trim(),
        engine_no: $('.card:has(.card-title:contains("PRODUCT DETAILS")) b:eq(1)').text().trim(),
        color: $('.card:has(.card-title:contains("PRODUCT DETAILS")) b:eq(2)').text().trim(),
        reg_no: $('.card:has(.card-title:contains("PRODUCT DETAILS")) b:eq(3)').text().trim()
    };
    var schemaCard = {
        start_date: $('.card:has(.card-title:contains("SCHEMA DETAILS")) b:eq(0)').text().trim(),
        monthly_payment: $('.card:has(.card-title:contains("SCHEMA DETAILS")) b:eq(1)').text().trim(),
        duration: $('.card:has(.card-title:contains("SCHEMA DETAILS")) b:eq(2)').text().trim(),
        balance: $('.card:has(.card-title:contains("SCHEMA DETAILS")) b:eq(3)').text().trim()
    };
    var method = $('#method').val();

    var leftHtml = `
    <div class="swal-left">
        <div class="swal-section">
            <strong>CUSTOMER DETAILS</strong><br/>
            Name: <b>${customerInfo.fullname}</b><br/>
            ID Card #: <b>${customerInfo.id_no}</b><br/>
            Contact #: <b>${customerInfo.contact_no}</b><br/>
            Address: <b>${customerInfo.address}</b>
        </div>
        <div class="swal-section">
            <strong>PRODUCT DETAILS</strong><br/>
            Model: <b>${productCard.model}</b><br/>
            Engine #: <b>${productCard.engine_no}</b><br/>
            Color: <b>${productCard.color}</b><br/>
            Reg. #: <b>${productCard.reg_no}</b>
        </div>
        <div class="swal-section">
            <strong>SCHEMA DETAILS</strong><br/>
            Start Date: <b>${schemaCard.start_date}</b><br/>
            Monthly Payment: <b>${schemaCard.monthly_payment}</b><br/>
            Duration: <b>${schemaCard.duration}</b><br/>
            Deal Balance: <b>${schemaCard.balance}</b>
        </div>

        <div class="swal-section">
            <strong>PAYMENT DETAILS</strong><br/>
            Amount: <b>${$('#amount').val()}</b><br/>
            Payment Discount: <b>${$('#payment_discount').val()}</b><br/>
            Final Amount: <b>${$('#final_amount').val()}</b><br/>
            Method: <b>${method}</b><br/>
            ${method=='card'?'Card Ref #: <b>'+$('#referenceNumberCard').val()+'</b><br/>':''}
            ${method=='cheque'?'Cheque #: <b>'+$('#referenceNumberCheque').val()+'</b><br/>Cheque Date: <b>'+$('#referenceDateCheque').val()+'</b><br/>':''}
            ${method=='banktransfer'?'Slip #: <b>'+$('#referenceNumberTransfer').val()+'</b><br/>Slip Date: <b>'+$('#referenceDateTransfer').val()+'</b><br/>':''}
            ${method=='corporate'?'Deal #: <b>'+$('#referenceNumberCorporate').val()+'</b><br/>Deal Date: <b>'+$('#referenceDateCorporate').val()+'</b><br/>':''}
            <br/>
            Payment Remark: <b>${$('#remarks').val()}</b>
        </div>
    </div>`;


    var rightHtml = `
    <div class="swal-right">
        <div id="swal-slip-preview" class="swal-slip">
            <em style="font-size:12px;color:#666;">No slip attached</em>
        </div>
    </div>`;

    var containerHtml = `<div class="swal-container">${leftHtml}${rightHtml}</div>`;

    var fileInput = (method=='banktransfer') ? document.getElementById("referencePathTransfer") :
                    (method=='corporate') ? document.getElementById("referencePathCorporate") : null;


    function showSwal(dataUrl, fileName){
        Swal.fire({
            title: 'Confirm Payment Details?',
            html: containerHtml,
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Yes — Submit',
            cancelButtonText: 'No — Go Back',
            width: '90%',
            maxWidth: '1000px',
            didOpen: function(){
                var left = document.querySelector('.swal-left');
                var right = document.querySelector('.swal-right .swal-slip');
                if(left && right){
                    right.style.height = left.offsetHeight + "px";
                }

                if(dataUrl){
                    document.getElementById('swal-slip-preview').innerHTML = `
                        <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                            <img src="${dataUrl}" style="max-width:400px; max-height:400px; border:1px solid #ccc; border-radius:6px;">
                            <span id="swal-zoom-btn" style="cursor:pointer; font-size:18px; color:#007bff;">&#128269; Zoom Slip</span>
                        </div>`;
                    document.getElementById('swal-zoom-btn').addEventListener('click', function(){


                        Swal.fire({
                            title: fileName || 'Slip Preview',
                            imageUrl: dataUrl,
                            imageAlt: fileName || 'Slip image',
                            showCloseButton: true,
                            showConfirmButton: false,
                            width: '95vw',
                            heightAuto: true
                        });
                    });
                }
            }
        }).then((result)=>{

          if(result.isConfirmed){
            var form = document.getElementById('paymentForm');
            if (form) {

              var formData = new FormData(form);
              formData.append('process_payment', '1'); // <-- IMPORTANT so PHP runs

              $.ajax({
                type: "POST",
                url: "<?php echo $siteurl; ?>functions_pay_installment.php",
                data: formData,
                processData: false,   // do NOT convert formData
                contentType: false,   // allow multipart/form-data upload
                beforeSend: function() {

                  Swal.fire({
                    title: "Processing Payment...",
                    text: "Please wait",
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                  });
                  $('#sbtn').prop('disabled', true);
                },
                success: function(response_json) {

                  let response;
                  try {
                      // If it's already an object, use it; otherwise try parsing
                      response = (typeof response_json === "string") ? JSON.parse(response_json) : response_json;
                  } catch (e) {
                      console.error("Invalid JSON response from server:", response_json);
                      console.error("Parsing error:", e);

                      // Show the exact response in Swal
                      Swal.fire({
                          icon: 'error',
                          title: 'Server Response Error',
                          html: `<pre style="text-align:left;">${response_json.replace(/</g, "&lt;").replace(/>/g, "&gt;")}</pre>`,
                          width: '90%',
                      });
                      return; // Stop further processing
                  }

                  if(response.status === "success") {
                    Swal.fire({
                      icon: 'success',
                      title: response.title ?? 'Payment Successful',
                      html: response.message ?? 'Payment has been recorded.',
                    }).then(() => {

                      var pathParts = window.location.pathname.split('/');
                      if (pathParts.length >= 4 && pathParts[2] === 'pay_installment') {
                        var redirectPath = '/' + pathParts[1] + '/customer/' + pathParts[3];
                        var redirectUrl = window.location.origin + redirectPath;
                        window.location.href = redirectUrl;
                      } else {
                        window.location.href = window.location.origin + '/customer/';
                      }
                    });
                  } else {
                    Swal.fire({
                      icon: 'error',
                      title: response.title ?? 'Error',
                      html: response.message ?? 'An error occurred during payment.'
                    });
                  }
                },
                error: function(xhr, status, error) {
                  let response;
                  try {
                      response = JSON.parse(xhr.responseText);
                  } catch (e) {
                      response = {
                          title: 'Request Failed!',
                          message: xhr.responseText || 'An unexpected error occurred.'
                      };
                  }

                  Swal.fire({
                    icon: 'error',
                    title: response.title || 'Request Failed!',
                    html: `<pre style="text-align:left;">${response.message || 'An unexpected error occurred.'}</pre>`,
                    width: '90%',
                  });
                }
              });
            } else {
              console.error("Payment form not found!");
            }
          } else {
            $('#amount').focus();
          }
        });
      }

      if(fileInput && fileInput.files.length>0){
        var file = fileInput.files[0];
        var reader = new FileReader();
        reader.onload = function(e){
            showSwal(e.target.result, file.name);
        };
        reader.readAsDataURL(file);
    } else {
        showSwal();
    }

    return false;
}


</script>

<style>
.swal-container {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-start;
}

.swal-left, .swal-right {
    flex: 1 1 300px;
}

.swal-left {
    text-align: left; /* ensure text is left-aligned */
}

.swal-left .swal-section {
    margin-bottom: 16px;
}

.swal-right .swal-slip {
    display: flex;
    align-items: flex-start;
    justify-content: center;
    overflow: visible;
    padding: 8px;
}

.swal2-popup {
    max-width: 1000px !important;
    width: 90% !important;
}
