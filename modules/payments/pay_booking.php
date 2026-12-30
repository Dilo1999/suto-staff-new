<?php if (!defined('direct')) {
  die('Sorry No Direct Access');
} ?>

<div class="row">
    <div class="large-12 columns">
        
        <h4><i class="fa fa-motorcycle"></i> BOOKING PAYMENT</h4>
        <?php
        
        $member_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($member_id > 0) {
        
            $memberQuery = "SELECT mem.*,
            modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id,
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
            WHERE mem.id=:member_id
            LIMIT 1";
            
            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute([':member_id' => $member_id]);
            $memberRow = $memberSql->fetch(PDO::FETCH_ASSOC);
            if (!$memberRow) {
                echo "<div class='label alert'><h2>Sorry Customer Not Found</h2></div>";
            } else {
                
                try {
                    
                    $sale_type = $memberRow['sale_type'];
                    
                    $payQuery = "SELECT SUM(amount) as paidAmount
                    FROM payments
                    WHERE user=:member_id AND type IN ('first','cash','bookingfee','additionaladvance')";
                    
                    $paySql = $db->prepare($payQuery);
                    $paySql->execute([':member_id' => $memberRow['id']]);
                    $payResult = $paySql->fetch(PDO::FETCH_ASSOC);
                    $paidAmount = (float) ($payResult['paidAmount'] ?? 0);
                    
                    $price = (float) $memberRow['sale_price'] - (float) $memberRow['max_discount'];
                    $balanceAmount = $price - $paidAmount;
                    ?>
                    <!-- Booking, Customer, Product, Price Details -->
                    <div class="row panel" style="text-transform: uppercase;">
                        <!-- Booking Details -->
                        <div class="col-sm-2">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">BOOKING DETAILS</h5>
                                    <span style='font-size: x-small;'>Booked Date : <b><?php echo htmlspecialchars($memberRow['booked_date']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Location : <b><?php echo htmlspecialchars($memberRow['locationName']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Type : <b><?php echo htmlspecialchars($memberRow['type']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Sub-Type : <b style="color: blue;"><?php echo htmlspecialchars($memberRow['sale_type']); ?></b></span>
                                </div>
                            </div>
                        </div>

                        <!-- Customer Details -->
                        <div class="col-sm-3">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">CUSTOMER DETAILS</h5>
                                    <span style='font-size: x-small;'>Name : <b><?php echo htmlspecialchars($memberRow['fullname']); ?></b></span><br>
                                    <span style='font-size: x-small;'>ID Card # : <b><?php echo htmlspecialchars($memberRow['id_no']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Contact # : <b><?php echo htmlspecialchars($memberRow['contact_no']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Address : <b><?php echo htmlspecialchars($memberRow['address']); ?></b></span>
                                </div>
                            </div>
                        </div>

                        <!-- Model/Product Details -->
                        <div class="col-sm-3">
                            <div class="card">
                                <div class="card-body">
                                    <?php if (empty($memberRow['member_product_id'])) { ?>
                                        <h5 class="card-title">MODEL DETAILS</h5>
                                        <span style='font-size: x-small;'>Model : <b><?php echo htmlspecialchars($memberRow['model_name']); ?></b></span><br>
                                        <span style='font-size: x-small;'>Year : <b><?php echo htmlspecialchars($memberRow['model_year']); ?></b></span><br>
                                        <span style='font-size: x-small;'>Color : <b><?php echo htmlspecialchars($memberRow['model_color']); ?></b></span><br>
                                    <?php } else { ?>
                                        <h5 class="card-title">PRODUCT DETAILS</h5>
                                        <span style='font-size: x-small;'>Engine # : <b><?php echo htmlspecialchars($memberRow['engine_no']); ?></b></span><br>
                                        <span style='font-size: x-small;'>Frame # : <b><?php echo htmlspecialchars($memberRow['frame_no']); ?></b></span><br>
                                        <span style='font-size: x-small;'>Color : <b><?php echo htmlspecialchars($memberRow['color']); ?></b></span><br>
                                        <span style='font-size: x-small;'>Model : <b><?php echo htmlspecialchars($memberRow['model']); ?></b></span><br>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>

                        <!-- Price Details -->
                        <div class="col-sm-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">PRICE DETAILS</h5>
                                    <span style='font-size: x-small;'>Price : <b><?php echo htmlspecialchars($memberRow['sale_price']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Discount : <b><?php echo htmlspecialchars($memberRow['max_discount']); ?></b> | Special Discount : <b><?php echo htmlspecialchars($memberRow['special_discount']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Advance : <b><?php echo htmlspecialchars($memberRow['min_advance']); ?></b></span><br>
                                    <span style='font-size: x-small;'>Paid : <b style="color: green; font-size: 18px;"><?php echo number_format($paidAmount, 2); ?></b>
                                    | Balance : <b style="color: red; font-size: 18px;"><?php echo number_format($balanceAmount, 2); ?></b></span><br>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php $_SESSION['key'] = mt_rand(1, 1000); ?>
                    
                    <!-- Payment Form -->
                    <div class="row panel">
                        <form id="paymentForm" action="" method="post" enctype="multipart/form-data" onsubmit="return validateForm();">
                            <div class='large-12 columns' id="info-box"></div>
                            <input type="hidden" name="key" value="<?php echo $_SESSION['key']; ?>">
                            <input type="hidden" name="balanceAmount" id="balanceAmount" value="<?php echo $balanceAmount; ?>">
                            <input type="hidden" name="paidAmount" id="paidAmount" value="<?php echo $paidAmount; ?>">
                            <input type="hidden" name="member_id" id="member_id" value="<?php echo $_GET['id']; ?>">
                            <input type="hidden" name="sale_type" id="sale_type" value="<?php echo $sale_type; ?>">


                            <!-- Amount -->
                            <div class="large-12 columns">
                                <span class="alert label">Amount:</span>
                                <input type="text" name="paymentAmount" id="paymentAmount" class="success">
                            </div>

                            <!-- Type -->
                            <div class="large-12 columns">
                                <span class="info label">Type:</span>
                                <select name="type" id="type">
                                    <?php if ($sale_type == 'fullcash') { ?>
                                        <option value="cash" selected>Cash</option>
                                        <option value="bookingfee">Booking Fee</option>
                                    <?php } else { ?>
                                        <option value="first" selected>First</option>
                                        <option value="bookingfee">Booking Fee</option>
                                        <option value="additionaladvance">Additional Advance</option>
                                    <?php } ?>
                                </select>
                            </div>

                            <!-- Method -->
                            <div class="large-12 columns">
                                <span class="info label">Method:</span>
                                <select name="method" id="method">
                                    <option value="" selected>Select</option>
                                    <option value="cash">Cash</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="card">Card</option>
                                    <option value="banktransfer">Bank Transfer</option>
                                    <option value="corporate">Corporate</option>
                                </select>

                                <!-- Dynamic Fields -->
                                <div id="cardDiv" style="display:none;">
                                    <label>Reference #:</label>
                                    <input type="text" name="referenceNumberCard" id="referenceNumberCard">
                                </div>
                                <div id="chequeDiv" style="display:none;">
                                    <label>Cheque #:</label>
                                    <input type="text" name="referenceNumberCheque" id="referenceNumberCheque">
                                    <label>Cheque Date:</label>
                                    <input type="text" name="referenceDateCheque" id="referenceDateCheque">
                                </div>
                                <div id="banktransferDiv" style="display:none;">
                                    <label>BLAZ #:</label>
                                    <input type="text" name="referenceNumberTransfer" id="referenceNumberTransfer">
                                    <label>Slip Date:</label>
                                    <input type="text" name="referenceDateTransfer" id="referenceDateTransfer">
                                    <label>Slip:</label>
                                    <input type="file" accept="image/png, image/jpeg, image/jpg" name="referencePathTransfer" id="referencePathTransfer">
                                </div>
                                <div id="corporateDiv" style="display:none;">
                                    <label>Deal #:</label>
                                    <input type="text" name="referenceNumberCorporate" id="referenceNumberCorporate">
                                    <label>Deal Date:</label>
                                    <input type="text" name="referenceDateCorporate" id="referenceDateCorporate">
                                    <label>Slip:</label>
                                    <input type="file" accept="image/png, image/jpeg, image/jpg" name="referencePathCorporate" id="referencePathCorporate">
                                </div>
                            </div>

                            <div class="large-12 columns">
                                <div class="alert-box info radius">Payment Taken By: <?php echo $_SESSION['staffname']; ?></div>
                                <button name="process_payment" id="sbtn" class="success button">Process</button>
                            </div>

                        </form>
                    </div>
                    <?php
                    
                } catch (PDOException $e) {
                    echo "<div class='label alert radius'>Db Error: " . htmlspecialchars($e->getMessage()) . '</div>';
                }
            }
        } else {
            echo "<div class='label alert'><h2>Sorry Customer Not Found</h2></div>";
        }
        ?>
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
    $('#paymentAmount').mask("###0.00", { reverse: true });

    $('*[name=payment_date], *[name=referenceDateCheque], *[name=referenceDateTransfer], *[name=referenceDateCorporate]').appendDtpicker({
        current: new Date(),
        dateFormat: "YYYY-MM-DD",
        dateOnly: true,
        closeOnSelected: true,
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

function validateForm() {
    var amount = $('#paymentAmount').val().trim();
    var type = $('#type').val();
    var method = $('#method').val();


    // Basic validation
    if (amount === "" || isNaN(amount) || parseFloat(amount) <= 0) {
        Swal.fire({
            icon: 'error',
            title: 'Missing or invalid amount',
            text: 'Please enter a valid payment amount.'
        }).then(() => {
            $('#paymentAmount').focus();
        });
        return false;
    }

    if (!type) {
        Swal.fire({
            icon: 'error',
            title: 'Payment type not selected',
            text: 'Please select the payment type.'
        }).then(() => {
            $('#type').focus();
        });
        return false;
    }

    if (!method) {
        Swal.fire({
            icon: 'error',
            title: 'Payment method not selected',
            text: 'Please select the payment method.'
        }).then(() => {
            $('#method').focus();
        });
        return false;
    }

    if(method === 'card' && $('#referenceNumberCard').val().trim() === "") {
        Swal.fire({ icon: 'error', title: 'Card Reference Missing', text: 'Please Enter Card Ref. Number.' }).then(()=>$('#referenceNumberCard').focus());
        return false;
    }
    if(method === 'cheque' && $('#referenceNumberCheque').val().trim() === "") {
        Swal.fire({ icon: 'error', title: 'Cheque Number Missing', text: 'Please Enter Cheque Number.' }).then(()=>$('#referenceNumberCheque').focus());
        return false;
    }

    if (method === 'banktransfer') {

        if ($('#referenceNumberTransfer').val().trim() === "") {
            Swal.fire({ icon: 'error', title: 'Transfer Slip Ref. Number Missing', text: 'Please Enter Transfer Slip Ref. Number.' })
            .then(function(){ $('#referenceNumberTransfer').focus(); });
            return false;
        }

        var btFileInput = $('#referencePathTransfer')[0];
        if (!btFileInput || !btFileInput.files || btFileInput.files.length === 0) {
            Swal.fire({ icon: 'error', title: 'Transfer Slip Required', text: 'Please Upload The Bank Transfer Slip.' })
            .then(function(){ $('#referencePathTransfer').focus(); });
            return false;
        }
    }


    if (method === 'corporate') {
        if ($('#referenceNumberCorporate').val().trim() === "") {
            Swal.fire({ icon: 'error', title: 'Deal Number Ref. Missing', text: 'Please Enter Corporate Deal Ref. Number.' })
            .then(function(){ $('#referenceNumberCorporate').focus(); });
            return false;
        }
        var corpFileInput = $('#referencePathCorporate')[0];
        if (!corpFileInput || !corpFileInput.files || corpFileInput.files.length === 0) {
            Swal.fire({ icon: 'error', title: 'Deal Slip Required', text: 'Please Upload The Corporate Slip.' })
            .then(function(){ $('#referencePathCorporate').focus(); });
            return false;
        }
    }

    showPaymentConfirmation();
    return false;
}


function showPaymentConfirmation() {

    var customerInfo = {
        fullname: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(0)').text().trim(),
        id_no: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(1)').text().trim(),
        contact_no: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(2)').text().trim(),
        address: $('.card:has(.card-title:contains("CUSTOMER DETAILS")) b:eq(3)').text().trim()
    };

    var bookingInfo = {
        booked_date: $('.card:has(.card-title:contains("BOOKING DETAILS")) b:eq(0)').text().trim(),
        location: $('.card:has(.card-title:contains("BOOKING DETAILS")) b:eq(1)').text().trim()
    };

    var productCard = {
        model: $('.card:has(.card-title:contains("PRODUCT DETAILS")) b:contains("Model")').text().trim(),
        engine_no: $('.card:has(.card-title:contains("PRODUCT DETAILS")) b:contains("Engine #")').text().trim(),
        frame_no: $('.card:has(.card-title:contains("PRODUCT DETAILS")) b:contains("Frame #")').text().trim()
    };

    var priceInfo = {
        price: $('.card:has(.card-title:contains("PRICE DETAILS")) b:eq(0)').text().trim(),
        discount: $('.card:has(.card-title:contains("PRICE DETAILS")) b:eq(1)').text().trim(),
        specialdiscount: $('.card:has(.card-title:contains("PRICE DETAILS")) b:eq(2)').text().trim(),
        advance: $('.card:has(.card-title:contains("PRICE DETAILS")) b:eq(3)').text().trim()
    };

    var type = $('#type').val();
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
            <strong>BOOKING & PRODUCT</strong><br/>
            Booked Date: <b>${bookingInfo.booked_date}</b><br/>
            Location: <b>${bookingInfo.location}</b><br/>
            Model: <b>${productCard.model}</b><br/>
            Engine #: <b>${productCard.engine_no}</b><br/>
            Frame #: <b>${productCard.frame_no}</b>
        </div>
        <div class="swal-section">
            <strong>PRICE DETAILS</strong><br/>
            Price: <b>${priceInfo.price}</b><br/>
            Discount: <b>${priceInfo.discount}</b><br/>
            Special Discount: <b>${priceInfo.specialdiscount}</b><br/>
            Min Advance: <b>${priceInfo.advance}</b>
        </div>
        <div class="swal-section">
            <strong>PAYMENT DETAILS</strong><br/>
            Amount: <b>${$('#paymentAmount').val()}</b><br/>
            Type: <b>${type}</b><br/>
            Method: <b>${method}</b><br/>
            ${method=='card'?'Card Ref #: <b>'+$('#referenceNumberCard').val()+'</b><br/>':''}
            ${method=='cheque'?'Cheque #: <b>'+$('#referenceNumberCheque').val()+'</b><br/>Cheque Date: <b>'+$('#referenceDateCheque').val()+'</b><br/>':''}
            ${method=='banktransfer'?'Slip #: <b>'+$('#referenceNumberTransfer').val()+'</b><br/>Slip Date: <b>'+$('#referenceDateTransfer').val()+'</b><br/>':''}
            ${method=='corporate'?'Deal #: <b>'+$('#referenceNumberCorporate').val()+'</b><br/>Deal Date: <b>'+$('#referenceDateCorporate').val()+'</b><br/>':''}
        </div>
    </div>`;

    var rightHtml = `
    <div class="swal-right">
        <div id="swal-slip-preview" class="swal-slip">
            <em style="font-size:12px;color:#666;">No slip attached</em>
        </div>
    </div>`;
    var containerHtml = `<div class="swal-container">${leftHtml}${rightHtml}</div>`;
    var fileInput = (method=='banktransfer') ? document.getElementById("referencePathTransfer") : (method=='corporate') ? document.getElementById("referencePathCorporate") : null;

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
                url: "<?php echo $siteurl; ?>functions_pay_booking.php",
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

                      let pathParts = window.location.pathname.split('/');
                      // pathParts: ["", "staff", "pay_booking", "59907"]
                      if(pathParts.length >= 4) {
                          let memberId = pathParts[3]; // "59907"
                          let redirectUrl = window.location.origin + '/staff/customer/' + memberId;
                          window.location.href = redirectUrl;
                      } else {
                          // fallback
                          window.location.href = window.location.origin + '/staff/customer/';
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
            $('#paymentAmount').focus();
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

@media (max-width: 600px) {
    .swal-container {
        flex-direction: column;
    }
}
</style>
