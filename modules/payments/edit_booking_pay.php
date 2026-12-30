<?php
if (!defined('direct')) {
  die('Sorry');
} ?>
<div class="row">
  <div class="large-12 columns">
    <h4><i class="fa fa-motorcycle"></i> EDIT BOOKING/ADVANCE PAYMENT (R-<?php echo $_GET['id']; ?>)</h4>

    <?php if (isset($_GET['id'])) {
      $payMasterQuery = 'SELECT pay.*,
      mem.*, loc.name as locationName, staff.fullname as staffname
      FROM payment_master as pay
      LEFT JOIN sales_staff as staff on pay.taken_by = staff.id
      LEFT JOIN members as mem on pay.user = mem.id
      LEFT JOIN locations as loc on mem.agent_id = loc.id
      WHERE pay.id =:id
      LIMIT 1';

      $payMasterSql = $db->prepare($payMasterQuery);
      $payMasterSql->bindValue(':id', $_GET['id'], PDO::PARAM_INT);
      $payMasterSql->execute();
      $payMasterRows = $payMasterSql->fetch(PDO::FETCH_ASSOC);

      if (!$payMasterRows) {
        echo "<div class='label alert'><h2>Sorry — Payment not found</h2></div>";
      } else {
         ?>

        <div class="row panel" style="text-transform: uppercase;">
          <!-- Booking Details -->

          <div class="col-sm-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">BOOKING DETAILS</h5>
                <span style='font-size: x-small;'>Booking Date : <b><?php echo htmlspecialchars($payMasterRows['booked_date']); ?></b></span><br>
                <span style='font-size: x-small;'>Type : <b><?php echo htmlspecialchars($payMasterRows['type']); ?></b></span><br>
                <span style='font-size: x-small;'>Sub Type : <b><?php echo htmlspecialchars($payMasterRows['sale_type']); ?></b></span><br>
                <span style='font-size: x-small;'>Conditions : <b><?php echo htmlspecialchars($payMasterRows['conditions']); ?></b></span>
              </div>
            </div>
          </div>

          <div class="col-sm-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">CUSTOMER DETAILS</h5>
                <span style='font-size: x-small;'>Customer Name : <b><?php echo htmlspecialchars($payMasterRows['fullname']); ?></b></span><br>
                <span style='font-size: x-small;'>ID Card # : <b><?php echo htmlspecialchars($payMasterRows['id_no']); ?></b></span><br>
                <span style='font-size: x-small;'>Contact # : <b><?php echo htmlspecialchars($payMasterRows['contact_no']); ?></b></span><br>
                <span style='font-size: x-small;'>Address : <b><?php echo htmlspecialchars($payMasterRows['address']); ?></b></span>
              </div>
            </div>
          </div>

          <div class="col-sm-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title">PAYMENT DETAILS</h5>
                <span style='font-size: x-small;'>Payment Date : <b><?php echo htmlspecialchars($payMasterRows['payment_date']); ?></b></span><br>
                <span style='font-size: x-small;'>Type : <b><?php echo htmlspecialchars($payMasterRows['type']); ?></b></span><br>
                <span style='font-size: x-small;'>Method : <b><?php echo htmlspecialchars($payMasterRows['method']); ?></b></span><br>
                <span style='font-size: x-small;'>Taken By : <b><?php echo htmlspecialchars($payMasterRows['staffname']); ?></b></span>
              </div>
            </div>
          </div>
        </div>
        <?php $_SESSION['key'] = mt_rand(1, 1000); ?>


        <div class="row panel">

          <!-- Payment Form -->
          <form id="paymentForm" action="" method="post" enctype="multipart/form-data" onsubmit="return validateForm();">
            <input type="hidden" name="payment_master_id" id="payment_master_id" value="<?php echo $_GET['id']; ?>">
            <input type="hidden" name="member_id" id="member_id" value="<?php echo $payMasterRows['user']; ?>">
            <input type="hidden" name="payment_date" id="payment_date" value="<?php echo $payMasterRows['payment_date']; ?>">
            <input type="hidden" name="old_referenceNumber" id="old_referenceNumber" value="<?php echo $payMasterRows['referenceNumber']; ?>">
            <input type="hidden" name="old_referenceDate" id="old_referenceDate" value="<?php echo $payMasterRows['referenceDate']; ?>">
            <input type="hidden" name="old_referencePath" id="old_referencePath" value="<?php echo $payMasterRows['referencePath']; ?>">
            <div class='large-12 columns' id="info-box"></div>

            <div class="large-12 columns">

              <div class="large-9 panel columns">

                <div class="large-12 columns">
                  <span class="alert label">Amount:</span>
                  <input type="text" name="amount" id="amount" value="<?php echo $payMasterRows['amount']; ?>">
                </div>

                <div class="large-12 columns">
                  <span class="primary label">Method:</span>
                  <select name="method" id="method">
                      <option value="">--- Select Method ---</option>
                      <option value="cash" <?php if ($payMasterRows['method'] == 'cash') {
                        echo 'SELECTED';
                      } ?>>Cash</option>
                      <option value="cheque" <?php if ($payMasterRows['method'] == 'cheque') {
                        echo 'SELECTED';
                      } ?>>Cheque</option>
                      <option value="card" <?php if ($payMasterRows['method'] == 'card') {
                        echo 'SELECTED';
                      } ?>>Card</option>
                      <option value="banktransfer" <?php if ($payMasterRows['method'] == 'banktransfer') {
                        echo 'SELECTED';
                      } ?>>Bank Transfer</option>
                      <option value="corporate" <?php if ($payMasterRows['method'] == 'corporate') {
                        echo 'SELECTED';
                      } ?>>Corporate</option>
                      <option value="exchange" <?php if ($payMasterRows['method'] == 'exchange') {
                        echo 'SELECTED';
                      } ?>>Exchange</option>
                  </select>
                </div>

                <!-- Dynamic Fields -->
                <div class="large-12 columns" id="cardDiv" style="display:none;">
                  <span class="primary label">Reference #:</span>
                  <input type="text" name="referenceNumberCard" id="referenceNumberCard" value="<?php echo $payMasterRows['referenceNumber']; ?>">
                </div>

                <div class="large-12 columns" id="chequeDiv" style="display:none;">
                  <span class="primary label">Cheque #:</span>
                  <input type="text" name="referenceNumberCheque" id="referenceNumberCheque" value="<?php echo $payMasterRows['referenceNumber']; ?>">
                  <span class="primary label">Cheque Date:</span>
                  <input type="text" name="referenceDateCheque" id="referenceDateCheque" value="<?php echo $payMasterRows['referenceDate']; ?>">
                </div>

                <div class="large-12 columns" id="banktransferDiv" style="display:none;">
                  <span class="primary label">BLAZ #:</span>
                  <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer" value="<?php echo $payMasterRows['referenceNumber']; ?>">
                  <span class="primary label">Slip Date:</span>
                  <input type="text" name="referenceDateTransfer" id="referenceDateTransfer" value="<?php echo $payMasterRows['referenceDate']; ?>">
                  <span class="primary label">Slip:</span>
                  <input type="file" accept="image/png, image/jpeg, image/jpg" name="referencePathTransfer" id="referencePathTransfer" >
                </div>

                <div class="large-12 columns" id="corporateDiv" style="display:none;">
                  <span class="primary label">Deal #:</span>
                  <input type="text" name="referenceNumberCorporate" id="referenceNumberCorporate" value="<?php echo $payMasterRows['referenceNumber']; ?>">
                  <span class="primary label">Deal Date:</span>
                  <input type="text" name="referenceDateCorporate" id="referenceDateCorporate" value="<?php echo $payMasterRows['referenceDate']; ?>">
                  <span class="primary label">Slip:</span>
                  <input type="file" accept="image/png, image/jpeg, image/jpg" name="referencePathCorporate" id="referencePathCorporate">
                </div>

              </div>

              <div class="large-3 panel columns" style="text-align:center;">
                <label><strong>Current Slip:</strong></label>
                <br>
                <?php if (!empty($payMasterRows['referencePath'])) {
                  // Fix: Remove leading ./ from path
                  $slipPath = str_replace('./', '', $payMasterRows['referencePath']);
                ?>
                  <img src="<?php echo $siteurl . $slipPath; ?>" id="exPath" style="width:90%; border:1px solid #ccc; padding:5px; border-radius:6px;" onerror="this.src='<?php echo $siteurl; ?>assets/images/no-image.png'; this.alt='Slip not found';">
                  <?php } else { ?> <div style="color:#777;">No slip uploaded</div><?php } ?>
              </div>

            </div>

            <div class="large-12 columns">
              <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
              <button type="submit" name="submit" class="button highlight radius">Update</button>
            </div>
          </form>
          <!-- Payment Form -->

        </div>
    <?php
      }
    } ?>
</div>
</div>

<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    // Masking & Datepickers
    $('*[name=amount]').mask("###0.00", { reverse: true });
    $('*[name=payment_date], *[name=referenceDateCheque], *[name=referenceDateTransfer], *[name=referenceDateCorporate]').appendDtpicker({
        current: new Date(),
        dateFormat: "YYYY-MM-DD",
        dateOnly: true,
        closeOnSelected: true,
    });

    // Reference numbers uppercase & remove spaces
    $('*[name=referenceNumberCheque], *[name=referenceNumberTransfer], *[name=referenceNumberCorporate]').keyup(function() {
        $(this).val($(this).val().replace(/ +?/g, '').toUpperCase());
    });

    // Payment method change
    $("#method").on('change', function() {
        showMethodDiv($(this).val());
    });
    showMethodDiv($("#method").val());

    if(!$('#payment_date').val()){

      $('#payment_date').appendDtpicker({
        current: new Date(),
        dateFormat: "YYYY-MM-DD",
        dateOnly: true,
        closeOnSelected: true
      });
    }
});

function formatDate(val) {
    return val ? val.split(" ")[0] : "";
}

function showMethodDiv(method) {
    $("#chequeDiv,#banktransferDiv,#corporateDiv,#cardDiv").hide();

    switch(method){
        case 'card':
            $("#cardDiv").show();
            $("#referenceNumberCard").val($("#old_referenceNumber").val());
            break;
        case 'cheque':
            $("#chequeDiv").show();
            $("#referenceNumberCheque").val($("#old_referenceNumber").val());
            $("#referenceDateCheque").val(formatDate($("#old_referenceDate").val()));
            break;
        case 'banktransfer':
            $("#banktransferDiv").show();
            $("#referenceNumberTransfer").val($("#old_referenceNumber").val());
            $("#referenceDateTransfer").val(formatDate($("#old_referenceDate").val()));
            break;
        case 'corporate':
            $("#corporateDiv").show();
            $("#referenceNumberCorporate").val($("#old_referenceNumber").val());
            $("#referenceDateCorporate").val(formatDate($("#old_referenceDate").val()));
            break;
        default:
            $("#referenceNumberCheque, #referenceNumberTransfer, #referenceNumberCorporate").val("");
            $("#referenceDateCheque, #referenceDateTransfer, #referenceDateCorporate").val("");
    }
}

function validateForm() {
    var amount = $('#amount').val().trim();
    var method = $('#method').val();

    // Amount validation
    if(amount === "" || isNaN(amount) || parseFloat(amount) <= 0) {
        Swal.fire({
            icon: 'error',
            title: 'Missing or invalid amount',
            text: 'Please enter a valid payment amount.'
        }).then(() => { $('#amount').focus(); });
        return false;
    }

    // Method validation
    if(!method){
        Swal.fire({
            icon: 'error',
            title: 'Payment method not selected',
            text: 'Please select the payment method.'
        }).then(() => { $('#method').focus(); });
        return false;
    }

    // Reference number & slip checks
    if(method === 'card' && $('#referenceNumberCard').val().trim() === "") {
        Swal.fire({ icon: 'error', title: 'Card Reference Missing', text: 'Please Enter Card Ref. Number.' })
            .then(()=>$('#referenceNumberCard').focus());
        return false;
    }
    if(method === 'cheque' && $('#referenceNumberCheque').val().trim() === "") {
        Swal.fire({ icon: 'error', title: 'Cheque Number Missing', text: 'Please Enter Cheque Number.' })
            .then(()=>$('#referenceNumberCheque').focus());
        return false;
    }
    if(method === 'banktransfer') {
        if($('#referenceNumberTransfer').val().trim() === "") {
            Swal.fire({ icon: 'error', title: 'Transfer Slip Ref. Number Missing', text: 'Please Enter Transfer Slip Ref. Number.' })
                .then(()=>$('#referenceNumberTransfer').focus());
            return false;
        }
        let newSlip = $("#referencePathTransfer")[0].files.length > 0;
        let oldSlip = $("#old_referencePath").val().trim() !== "";
        if(!newSlip && !oldSlip){
            Swal.fire({ icon: 'error', title: 'Transfer Slip Required', text: 'Please upload the bank transfer slip.' })
                .then(()=> $("#referencePathTransfer").focus());
            return false;
        }
    }
    if(method === 'corporate') {
        if($('#referenceNumberCorporate').val().trim() === "") {
            Swal.fire({ icon: 'error', title: 'Deal Number Ref. Missing', text: 'Please Enter Corporate Deal Ref. Number.' })
                .then(()=>$('#referenceNumberCorporate').focus());
            return false;
        }
        let newSlip = $("#referencePathCorporate")[0].files.length > 0;
        let oldSlip = $("#old_referencePath").val().trim() !== "";
        if(!newSlip && !oldSlip){
            Swal.fire({ icon: 'error', title: 'Corporate Slip Required', text: 'Please upload the corporate slip.' })
                .then(()=> $("#referencePathCorporate").focus());
            return false;
        }
    }

    showPaymentConfirmation();
    return false;
}

function showPaymentConfirmation() {
    // --- CUSTOMER INFO ---
    var customerInfo = {
        fullname: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(0)').text().trim(),
        id_no: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(1)').text().trim(),
        contact_no: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(2)').text().trim(),
        address: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(3)').text().trim()
    };

    // --- BOOKING INFO ---
    var bookingInfo = {
        booked_date: $('.card:has(.card-title:contains("BOOKING DETAILS")) b:eq(0)').text().trim(),
        type: $('.card:has(.card-title:contains("BOOKING DETAILS")) b:eq(1)').text().trim(),
        sale_type: $('.card:has(.card-title:contains("BOOKING DETAILS")) b:eq(2)').text().trim(),
        conditions: $('.card:has(.card-title:contains("BOOKING DETAILS")) b:eq(3)').text().trim()
    };

    // --- PAYMENT INFO ---
    var paymentInfo = {
        payment_date: $('.card:has(.card-title:contains("PAYMENT DETAILS")) b:eq(0)').text().trim(),
        type: $('.card:has(.card-title:contains("PAYMENT DETAILS")) b:eq(1)').text().trim(),
        method: $('.card:has(.card-title:contains("PAYMENT DETAILS")) b:eq(2)').text().trim(),
        staffname: $('.card:has(.card-title:contains("PAYMENT DETAILS")) b:eq(3)').text().trim()

    };

    var method = $('#method').val();

    // --- HTML CONTAINER ---
    var leftHtml = `
        <div class="swal-left" style="text-transform: uppercase;">
            <div class="swal-section">
                <strong>CUSTOMER DETAILS</strong><br/>
                Name: <b>${customerInfo.fullname}</b><br/>
                ID Card #: <b>${customerInfo.id_no}</b><br/>
                Contact #: <b>${customerInfo.contact_no}</b><br/>
                Address: <b>${customerInfo.address}</b>
            </div>
            <div class="swal-section">
                <strong>BOOKING DETAILS</strong><br/>
                Booked Date: <b>${bookingInfo.booked_date}</b><br/>
                Type: <b>${bookingInfo.type}</b><br/>
                Sale Type: <b>${bookingInfo.sale_type}</b><br/>
                Conditions: <b>${bookingInfo.conditions}</b>
            </div>
            <div class="swal-section">
                <strong>PAYMENT DETAILS</strong><br/>
                Payment Date: <b>${paymentInfo.payment_date}</b><br/>
                Type: <b>${paymentInfo.type}</b><br/>
                Method: <b>${paymentInfo.method}</b><br/>
                Taken By: <b>${paymentInfo.staffname}</b><br/>
                Amount: <b style='color:blue'>${$('#amount').val()}</b>
            </div>
        </div>`;

    var rightHtml = `
        <div class="swal-right">
            <div id="swal-slip-preview" class="swal-slip">
                <em style="font-size:12px;color:#666;">No slip attached</em>
            </div>
        </div>`;

    var containerHtml = `<div class="swal-container">${leftHtml}${rightHtml}</div>`;

    // --- FILE INPUT & EXISTING SLIP ---
    var fileInput = null;
    var exPath =  $('#exPath').attr('src');;


    if(method === 'banktransfer') {
        fileInput = document.getElementById("referencePathTransfer");
    } else if(method === 'corporate') {
        fileInput = document.getElementById("referencePathCorporate");
    }

    // --- SHOW SWAL PREVIEW FUNCTION ---
    function showSwal(dataUrl, fileName) {
        // Fix server path if relative
        let imgSrc = dataUrl;
        if(dataUrl && !dataUrl.startsWith("data:") && dataUrl.startsWith("./")) {
            imgSrc = dataUrl.replace("./", "/");
        }

        Swal.fire({
            title: 'Confirm Payment Details?',
            html: containerHtml,
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Yes — Submit',
            cancelButtonText: 'No — Go Back',
            width: '90%',
            maxWidth: '1000px',
            didOpen: function() {
                // Match heights
                var left = document.querySelector('.swal-left');
                var right = document.querySelector('.swal-right .swal-slip');
                if(left && right) right.style.height = left.offsetHeight + "px";

                if(imgSrc){
                    document.getElementById('swal-slip-preview').innerHTML = `
                        <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                            <img src="${imgSrc}" style="max-width:400px; max-height:400px; border:1px solid #ccc; border-radius:6px;">
                            <span id="swal-zoom-btn" style="cursor:pointer; font-size:18px; color:#007bff;">&#128269; Zoom Slip</span>
                        </div>`;

                    document.getElementById('swal-zoom-btn').addEventListener('click', function(){
                        Swal.fire({
                            title: fileName || 'Slip Preview',
                            imageUrl: imgSrc,
                            imageAlt: fileName || 'Slip image',
                            showCloseButton: true,
                            showConfirmButton: false,
                            width: '95vw',
                            heightAuto: true
                        });
                    });
                }
            }
        }).then((result) => {
            if(result.isConfirmed){
                // --- AJAX FORM SUBMIT ---
                var form = document.getElementById('paymentForm');
                if(form){
                    var formData = new FormData(form);
                    formData.append('process_payment', '1'); // trigger PHP

                    $.ajax({
                        type: "POST",
                        url: "<?php echo $siteurl; ?>functions_edit_booking_pay.php",
                        data: formData,
                        processData: false,
                        contentType: false,
                        beforeSend: function() {
                            Swal.fire({
                                title: "Processing Payment...",
                                text: "Please wait",
                                allowOutsideClick: false,
                                didOpen: () => { Swal.showLoading(); }
                            });
                        },
                        success: function(response_json){
                            let response;
                            try {
                                response = (typeof response_json === "string") ? JSON.parse(response_json) : response_json;
                            } catch(e){
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Server Response Error',
                                    html: `<pre style="text-align:left;">${response_json.replace(/</g, "&lt;").replace(/>/g, "&gt;")}</pre>`,
                                    width: '90%',
                                });
                                return;
                            }

                            if(response.status === "success"){

                                Swal.fire({
                                    icon: 'success',
                                    title: response.title ?? 'Payment Successful',
                                    html: response.message ?? 'Payment has been recorded.'
                                }).then(() => {

                                  let pathParts = window.location.pathname.split('/');
                                  let member_id = $('#member_id').val().trim();
                                  let redirectUrl = window.location.origin + '/staff/customer/' + member_id;
                                  window.location.href = redirectUrl;
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: response.title ?? 'Error',
                                    html: response.message ?? 'An error occurred during payment.'
                                });
                            }
                        },
                        error: function(xhr){
                            let response;
                            try{
                                response = JSON.parse(xhr.responseText);
                            } catch(e){
                                response = { title: 'Request Failed!', message: xhr.responseText || 'An unexpected error occurred.' };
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
                $('#paymentAmount').focus();
            }
        });
    }

    // --- HANDLE NEW / EXISTING SLIP ---
    if(fileInput && fileInput.files.length > 0){
        var file = fileInput.files[0];
        var reader = new FileReader();
        reader.onload = function(e){
            showSwal(e.target.result, file.name);
        };
        reader.readAsDataURL(file);
    } else if(exPath && exPath.trim() !== ""){
        showSwal(exPath, "Existing Slip");
    } else {
        showSwal(null);
    }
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

@media (max-width: 600px) {
    .swal-container {
        flex-direction: column;
    }
}
</style>
