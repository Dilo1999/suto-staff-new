<?php
if (!defined('direct')) {
  die('Sorry');
}
include_once './function_payments_sync.php';
?>
<div class="row">
  <div class="large-12 columns">
    <h4><i class="fa fa-motorcycle"></i> EDIT INSTALLMENT PAYMENT (R-<?php echo $_GET['id']; ?>)</h4>

    <p>STILL UNDER CONSTRUCTION</p>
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
    closeOnSelected: true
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

  var discountGiven = $("#discountGiven").val();
  if(discountGiven) {
    $("#max_discount_div").show();
  } else{
    $("#max_discount_div").hide();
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
    var max_discount = $('#max_discount').val();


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
    if(max_discount > 0 && $('#remarks').val().trim() === "") {
        Swal.fire({ icon: 'error', title: 'Remarks Missing', text: 'Please Enter Remarks For Discount.' })
            .then(()=>$('#remarks').focus());
        return false;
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
