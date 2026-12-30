<?php
// header("Cache-Control: public, max-age=$cache_lifetime");
// header("Access-Control-Allow-Origin: 'https://www.litusautomobiles.com'");
// header("Access-Control-Allow-Headers: 'X-Requested-With,content-type'");
// header("Access-Control-Allow-Methods: 'GET, POST, OPTIONS, PUT, PATCH, DELETE'");
header('Cache-Control: no cache');
session_start();
ob_start();
define('direct', 'true');
if (!isset($_SESSION['staff_id'])) {
  header('location: login.php');
  exit();
}
include 'config.php';
require_once __DIR__ . '/get_installment_cal.php';
require_once __DIR__ . '/get_crossCheckPaymentRecords.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width" />
    <title>LITUS App</title>

    <script type="text/javascript" src="https://code.jquery.com/jquery-2.1.0.min.js"></script>
    <script type="text/javascript" src="https://kit.fontawesome.com/f9ed934ef0.js" crossorigin="anonymous"></script>
    <script type="text/javascript" src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/2.0.8/js/dataTables.js"></script>

    <script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jbox/Source/jBox.min.js"></script>
    <script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
    <script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/vendor/jquery.cookie.js"></script>

    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/2.0.8/css/dataTables.dataTables.css" />
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <script type="text/javascript">
    $("select").minimalect();

    $("#selectsearch").change(function() {
        var action = $(this).val();
        $("#search-form").attr("action", "<?php echo $siteurl; ?>pay/" + action);
    });

    function lookup(inputString) {
        let debounceTimer;
        let currentRequest;

        if (inputString.length == 0) {
            $('#suggestions').hide();
        } else if (inputString.length < 6) {
            $('#suggestions').hide();
        } else {
            clearTimeout(debounceTimer);

            debounceTimer = setTimeout(function() {
                // Cancel the previous request if it exists
                if (currentRequest) {
                    currentRequest.abort();
                }

                currentRequest = $.ajax({
                    type: "POST",
                    url: "<?php echo $siteurl; ?>get_master_search_api.php", // Use HTTPS
                    header: {
                        'Access-Control-Allow-Origin': '*'
                    },
                    data: {
                        id: inputString
                    },
                    success: function(data) {
                        if (data.length > 0) {
                            $('#suggestions').slideDown();
                            $('#autoSuggestionsList').html(data);
                        } else {
                            $('#suggestions').hide();
                        }
                    },
                    error: function(xhr, status, error) {
                        if (status !== 'abort') {
                            console.error("Error with request:", error);
                        }
                    }
                });
            }, 300); // Adjust debounce delay as needed
        }
    }


    // function lookup(inputString) {
    //     if (inputString.length == 0) {
    //         $('#suggestions').hide();
    //     } else {
    //         $.get("<?php echo $siteurl; ?>api.php", {
    //             id: "" + inputString + "",
    //             type: "master_search",
    //             datatype: "json"
    //         }, function(data) {
    //             if (data.length > 0) {
    //                 $('#suggestions').slideDown();
    //                 $('#autoSuggestionsList').html(data);
    //             }
    //         });
    //     }
    // }

    function fill(id) {
        $("#destination").val(id);
        $("#suggestions").hide();
    }
    </script>

    <link rel="stylesheet" href="<?php echo $siteurl; ?>javascripts/jbox/Source/jBox.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $siteurl; ?>stylesheets/normalize.css" />
    <link rel="stylesheet" href="<?php echo $siteurl; ?>stylesheets/app.css" />
    <link rel="stylesheet" href="<?php echo $siteurl; ?>stylesheets/site.css">
    <link rel="stylesheet" href="<?php echo $siteurl; ?>javascripts/colorbox.css">
    <link rel="stylesheet" href="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.css">
    <link rel="stylesheet" type="text/css" href="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.css"
        media="screen" />
    <link rel="stylesheet" href="<?php echo $siteurl; ?>style.css">
    <style>
    #autoSuggestionsList {
        position: absolute;
        z-index: 2000;
        background: lightcyan;
        margin-top: -5px;
        box-sizing: border-box;
        width: 98%;
        font-family: Century Gothic, CenturyGothic, AppleGothic, sans-serif;

    }

    .list {
        width: 100%;
        padding: 10px;
        border-bottom: 1px solid lightgray;
        font-size: small;
        height: 80px;
        text-transform: capitalize;
    }

    .dropbtn:hover {
        background-color: #3e8e41;
    }

    .dropbtn {
        background-color: #44445A;
        color: white;
        padding: 14px;
        font-size: 14px;
        border: none;
        min-width: 200px;
    }

    .dropdown {
        position: relative;
        display: inline-block;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        background-color: #f1f1f1;
        min-width: 200px;
        box-shadow: 0px 8px 16px 0px rgba(0, 0, 0, 0.2);
        z-index: 1;
        font-size: 12px;
    }

    .dropdown-content a {
        color: black;
        padding: 12px 16px;
        text-decoration: none;
        display: block;
    }

    .dropdown-content a:hover {
        background-color: #ddd;
    }

    .dropdown:hover .dropdown-content {
        display: block;
    }

    .dropdown:hover .dropbtn {
        background-color: #3e8e41;
    }
    </style>
</head>

<body>
    <div class="header noPrint">
        <div class="small-12 medium-5 large-2 columns">
            <div class="header-logo">
                <img src="<?php echo $siteurl; ?>images/LA logo.png" width="130">
            </div>
        </div>
        <div class="small-12 medium-5 large-8 column">
            <input type="text" onkeyup="lookup(this.value);"
                placeholder="Search Customer (Id #, Contact #, Name, Reg #)">
            <div id="suggestions">
                <div id="autoSuggestionsList"></div>
            </div>
        </div>
        <div class="small-12 medium-5 large-2 column">
            <div class="header-label">
                <span style="font-size: 8px;">Welcome</span><br>
                <span><?= $_SESSION['staffname'] ?> - <?= $_SESSION['user_level'] ?></span><br>
            </div>
        </div>
    </div>

    <?php
    // Pending refund request count — used as a badge on the Payments dropdown for root/admin/finance.
    $pendingRefundReqCount = 0;
    if (preg_match('/root|admin|finance/', $_SESSION['user_level'])) {
        try {
            $cntSql = $db->query("SELECT COUNT(*) FROM refund_requests WHERE status='pending'");
            $pendingRefundReqCount = (int) $cntSql->fetchColumn();
        } catch (Exception $e) {
            $pendingRefundReqCount = 0; // table may not exist yet during a half-deployed state
        }
    }
    ?>

    <div class="body-panel noPrint">
        <div class="large-12 medium-12 small-12 columns">
            <?php if (preg_match('/root/', $_SESSION['user_level'])) { ?>
            <button class="dropbtn" onclick="location.href='<?php echo $siteurl; ?>'">
                <i class="fa fa-tachometer"></i>Dashboard
            </button>

            <button class="dropbtn"><i class="fa fa-motorcycle"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>available-products"> Available Products</a>
            </button>

            <button class="dropbtn"><i class="fa fa-server"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-products"> Product Management</a>
            </button>

            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>manage-bookings"> Manage Bookings</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-credit-card"></i> Payments
                    <?php if ($pendingRefundReqCount > 0) { ?><span style="background:red; color:white; border-radius:10px; padding:1px 7px; font-size:10px; margin-left:4px;"><?php echo $pendingRefundReqCount; ?></span><?php } ?>
                </button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-payment">View Payments</a>
                    <a href="<?php echo $siteurl; ?>find-payment-reference">Find Payment By Reference</a>
                    <a href="<?php echo $siteurl; ?>view-approval-payment">View Payment Approval</a>
                    <a href="<?php echo $siteurl; ?>pending-refunds">Pending Refunds</a>
                    <a href="<?php echo $siteurl; ?>refund-requests">Refund Requests<?php if ($pendingRefundReqCount > 0) { ?> <span style="background:red; color:white; border-radius:10px; padding:1px 7px; font-size:10px;"><?php echo $pendingRefundReqCount; ?></span><?php } ?></a>
                </div>
            </div>

            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-denomination"> Denominations</a>
            </button>

            <button class="dropbtn"><i class="fa fa-share-square-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-dispatches"> Manage Dispatches</a>
            </button>
            <button class="dropbtn"><i class="fa fa-handshake-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-reg-handover"> Manage Hand-Overes</a>
            </button>

            <button class="dropbtn"><i class="fa fa-percent"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-promotions"> Manage Promotions</a>
            </button>
            <button class="dropbtn"><i class="fa fa-life-ring"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-model"> Manage Models</a>
            </button>
            <button class="dropbtn"><i class="fa fa-ship"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-shipment"> Manage Shipmets</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-cube"></i> Products Allocation</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-assign-products">Assign Product</a>
                    <a href="<?php echo $siteurl; ?>view-remove-products">Remove Product</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-university"></i> LITUS Operations</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>sales-registration">Pending Registrations</a>
                    <a href="<?php echo $siteurl; ?>view-registration">Manage Registrations</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-annualfee">Manage AnnualFee</a>
                    <a href="<?php echo $siteurl; ?>view-roadworthiness">Manage Roadworthiness</a>
                    <a href="<?php echo $siteurl; ?>view-insurance">Manage Insurance</a>
                    <a href="<?php echo $siteurl; ?>view-violation">Manage Violation</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-ownershiptransfer">Manage Ownership Transfer</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-book"></i> Reports</button>
                <div class="dropdown-content">

                    <a href="<?php echo $siteurl; ?>total-sales-report">Total Sales Report</a>
                    <a href="<?php echo $siteurl; ?>total-collections-report">Total Collections Report</a>

                    <a href="<?php echo $siteurl; ?>total-other-collections-report">Total Other Collections Report</a>
                    <a href="<?php echo $siteurl; ?>total-refund-report">Total Refund Report</a>

                    <a href="<?php echo $siteurl; ?>staff-sales-report">Staff Sales Report</a>
                    <a href="<?php echo $siteurl; ?>staff-sales-summary-report">Staff Sales Summary Report</a>

                    <a href="<?php echo $siteurl; ?>team-sales-report">Team Sales Report</a>
                    <a href="<?php echo $siteurl; ?>team-sales-summary-report">Team Sales Summary Report</a>
                    <a href="<?php echo $siteurl; ?>sales-commission-report">Sales Commission Report</a>
                    <a href="<?php echo $siteurl; ?>sales-remark-report">Sales Remark Report</a>

                    <a href="<?php echo $siteurl; ?>stock-reports">Stock Report</a>
                    <a href="<?php echo $siteurl; ?>stock-summary-reports">Stock Summary Report</a>

                    <a href="<?php echo $siteurl; ?>dispatch-report">Dispatch Report</a>
                    <a href="<?php echo $siteurl; ?>registration-report">Registration Report</a>
                    <a href="<?php echo $siteurl; ?>annualfee-report">Annual Fee Report</a>
                    <a href="<?php echo $siteurl; ?>roadworthiness-report">Roadworthiness Report</a>
                    <a href="<?php echo $siteurl; ?>insurance-report">Insurance Report</a>

                    <a href="<?php echo $siteurl; ?>shipment-report">Shipment Report</a>

                    <a href="<?php echo $siteurl; ?>receivables-report">Receivables Report</a>
                    <a href="<?php echo $siteurl; ?>outstanding-report">Outstanding Report</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-pie-chart"></i> Accounts</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-bankstatement">Bank Statements</a>
                    <a href="<?php echo $siteurl; ?>view-depositaccount">Deposit Accounts</a>
                    <a href="<?php echo $siteurl; ?>view-cash-verification">Cash Verify</a>
                    <a href="<?php echo $siteurl; ?>view-other-verification">Other Verify</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-gears"></i> Settings</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-user">Users</a>
                    <a href="<?php echo $siteurl; ?>view-location">Showrooms</a>
                    <a href="<?php echo $siteurl; ?>view-financer">Financers</a>
                    <a href="<?php echo $siteurl; ?>view-blacklist">Black-List</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-gavel"></i> IT Back-End</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>it_payment_sync_paymaster">Payment_Sync_Paymaster</a>
                    <a href="<?php echo $siteurl; ?>pay-master-crosscheck">Pay-Master Crosscheck</a>
                    <a href="<?php echo $siteurl; ?>exchange-crosscheck">Exchange Crosscheck</a>
                    <a href="<?php echo $siteurl; ?>remove-dup-remarks">Remove Dup. Remarks</a>
                </div>
            </div>

            <?php } elseif (preg_match('/admin/', $_SESSION['user_level'])) { ?>
            <button class="dropbtn" onclick="location.href='<?php echo $siteurl; ?>'"><i class="fa fa-tachometer"></i>
                Dashboard</button>
            <button class="dropbtn"><i class="fa fa-motorcycle"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>available-products"> Available Products</a>
            </button>
            <button class="dropbtn"><i class="fa fa-server"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-products"> Product Management</a>
            </button>
            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>manage-bookings"> Manage Bookings</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-credit-card"></i> Payments
                    <?php if ($pendingRefundReqCount > 0) { ?><span style="background:red; color:white; border-radius:10px; padding:1px 7px; font-size:10px; margin-left:4px;"><?php echo $pendingRefundReqCount; ?></span><?php } ?>
                </button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-payment">View Payments</a>
                    <a href="<?php echo $siteurl; ?>find-payment-reference">Find Payment By Reference</a>
                    <a href="<?php echo $siteurl; ?>view-approval-payment">View Payment Approval</a>
                    <a href="<?php echo $siteurl; ?>pending-refunds">Pending Refunds</a>
                    <a href="<?php echo $siteurl; ?>refund-requests">Refund Requests<?php if ($pendingRefundReqCount > 0) { ?> <span style="background:red; color:white; border-radius:10px; padding:1px 7px; font-size:10px;"><?php echo $pendingRefundReqCount; ?></span><?php } ?></a>
                </div>
            </div>

            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-denomination"> Denominations</a>
            </button>

            <button class="dropbtn"><i class="fa fa-share-square-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-dispatches"> Manage Dispatches</a>
            </button>
            <button class="dropbtn"><i class="fa fa-handshake-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-reg-handover"> Manage Hand-Overes</a>
            </button>
            <button class="dropbtn"><i class="fa fa-life-ring"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-model"> Manage Models</a>
            </button>
            <button class="dropbtn"><i class="fa fa-ship"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-shipment"> Manage Shipmets</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-cube"></i> Products Allocation</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-assign-products">Assign Product</a>
                    <a href="<?php echo $siteurl; ?>view-remove-products">Remove Product</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-university"></i> LITUS Operations</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>sales-registration">Pending Registrations</a>
                    <a href="<?php echo $siteurl; ?>view-registration">Manage Registrations</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-annualfee">Manage AnnualFee</a>
                    <a href="<?php echo $siteurl; ?>view-roadworthiness">Manage Roadworthiness</a>
                    <a href="<?php echo $siteurl; ?>view-insurance">Manage Insurance</a>
                    <a href="<?php echo $siteurl; ?>view-violation">Manage Violation</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-ownershiptransfer">Manage Ownership Transfer</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-book"></i> Reports</button>
                <div class="dropdown-content">

                    <a href="<?php echo $siteurl; ?>total-sales-report">Total Sales Report</a>

                    <a href="<?php echo $siteurl; ?>total-collections-report">Total Collections Report</a>

                    <a href="<?php echo $siteurl; ?>total-other-collections-report">Total Other Collections Report</a>
                    <a href="<?php echo $siteurl; ?>total-refund-report">Total Refund Report</a>

                    <a href="<?php echo $siteurl; ?>staff-sales-report">Staff Sales Report</a>
                    <a href="<?php echo $siteurl; ?>staff-sales-summary-report">Staff Sales Summary Report</a>

                    <a href="<?php echo $siteurl; ?>team-sales-report">Team Sales Report</a>
                    <a href="<?php echo $siteurl; ?>team-sales-summary-report">Team Sales Summary Report</a>
                    <a href="<?php echo $siteurl; ?>sales-commission-report">Sales Commission Report</a>
                    <a href="<?php echo $siteurl; ?>sales-remark-report">Sales Remark Report</a>

                    <a href="<?php echo $siteurl; ?>stock-reports">Stock Report</a>
                    <a href="<?php echo $siteurl; ?>stock-summary-reports">Stock Summary Report</a>

                    <a href="<?php echo $siteurl; ?>dispatch-report">Dispatch Report</a>
                    <a href="<?php echo $siteurl; ?>registration-report">Registration Report</a>
                    <a href="<?php echo $siteurl; ?>annualfee-report">Annual Fee Report</a>
                    <a href="<?php echo $siteurl; ?>roadworthiness-report">Roadworthiness Report</a>
                    <a href="<?php echo $siteurl; ?>insurance-report">Insurance Report</a>

                    <a href="<?php echo $siteurl; ?>shipment-report">Shipment Report</a>

                </div>
            </div>

            <?php } elseif (preg_match('/supervisor/', $_SESSION['user_level'])) { ?>
            <button class="dropbtn" onclick="location.href='<?php echo $siteurl; ?>'"><i class="fa fa-tachometer"></i>
                Dashboard</button>
            <button class="dropbtn"><i class="fa fa-motorcycle"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>available-products"> Available Products</a>
            </button>
            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>manage-bookings"> Manage Bookings</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-credit-card"></i> Payments</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-payment">View Payments</a>
                    <a href="<?php echo $siteurl; ?>find-payment-reference">Find Payment By Reference</a>
                </div>
            </div>

            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-denomination"> Denominations</a>
            </button>
            <button class="dropbtn"><i class="fa fa-share-square-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-dispatches"> Manage Dispatches</a>
            </button>
            <button class="dropbtn"><i class="fa fa-handshake-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-reg-handover"> Manage Hand-Overes</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-university"></i> LITUS Operations</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>sales-registration">Pending Registrations</a>
                    <a href="<?php echo $siteurl; ?>view-registration">Manage Registrations</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-annualfee">Manage AnnualFee</a>
                    <a href="<?php echo $siteurl; ?>view-roadworthiness">Manage Roadworthiness</a>
                    <a href="<?php echo $siteurl; ?>view-insurance">Manage Insurance</a>
                    <a href="<?php echo $siteurl; ?>view-violation">Manage Violation</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-ownershiptransfer">Manage Ownership Transfer</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>stock-reports">Stock Report</a>
                    <a href="<?php echo $siteurl; ?>stock-summary-reports">Stock Summary Report</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-book"></i> Reports</button>
                <div class="dropdown-content">

                    <a href="<?php echo $siteurl; ?>total-sales-report">Total Sales Report</a>
                    <a href="<?php echo $siteurl; ?>total-collections-report">Total Collections Report</a>

                    <a href="<?php echo $siteurl; ?>total-other-collections-report">Total Other Collections Report</a>
                    <a href="<?php echo $siteurl; ?>total-refund-report">Total Refund Report</a>
                    <a href="<?php echo $siteurl; ?>sales-commission-report">Sales Commission Report</a>
                    <a href="<?php echo $siteurl; ?>sales-remark-report">Sales Remark Report</a>

                    <a href="<?php echo $siteurl; ?>stock-reports">Stock Report</a>
                    <a href="<?php echo $siteurl; ?>stock-summary-reports">Stock Summary Report</a>
                </div>
            </div>
            <?php } elseif (preg_match('/sales/', $_SESSION['user_level'])) { ?>
            <button class="dropbtn" onclick="location.href='<?php echo $siteurl; ?>'"><i class="fa fa-tachometer"></i>
                Dashboard</button>
            <button class="dropbtn"><i class="fa fa-motorcycle"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>available-products"> Available Products</a>
            </button>
            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>manage-bookings"> Manage Bookings</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-credit-card"></i> Payments</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-payment">View Payments</a>
                    <a href="<?php echo $siteurl; ?>find-payment-reference">Find Payment By Reference</a>
                </div>
            </div>

            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-denomination"> Denominations</a>
            </button>
            <button class="dropbtn"><i class="fa fa-share-square-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-dispatches"> Manage Dispatches</a>
            </button>
            <button class="dropbtn"><i class="fa fa-handshake-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-reg-handover"> Manage Hand-Overes</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-university"></i> LITUS Operations</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>sales-registration">Pending Registrations</a>
                    <a href="<?php echo $siteurl; ?>view-registration">Manage Registrations</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-annualfee">Manage AnnualFee</a>
                    <a href="<?php echo $siteurl; ?>view-roadworthiness">Manage Roadworthiness</a>
                    <a href="<?php echo $siteurl; ?>view-insurance">Manage Insurance</a>
                    <a href="<?php echo $siteurl; ?>view-violation">Manage Violation</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-ownershiptransfer">Manage Ownership Transfer</a>
                </div>
            </div>
            <?php } elseif (preg_match('/service/', $_SESSION['user_level'])) { ?>
            <button class="dropbtn" onclick="location.href='<?php echo $siteurl; ?>'"><i class="fa fa-tachometer"></i>
                Dashboard</button>
            <button class="dropbtn"><i class="fa fa-motorcycle"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>available-products"> Available Products</a>
            </button>
            <button class="dropbtn"><i class="fa fa-share-square-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-dispatches"> Manage Dispatches</a>
            </button>
            <button class="dropbtn"><i class="fa fa-handshake-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-reg-handover"> Manage Hand-Overes</a>
            </button>
            <?php } elseif (preg_match('/finance/', $_SESSION['user_level'])) { ?>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-credit-card"></i> Payments
                    <?php if ($pendingRefundReqCount > 0) { ?><span style="background:red; color:white; border-radius:10px; padding:1px 7px; font-size:10px; margin-left:4px;"><?php echo $pendingRefundReqCount; ?></span><?php } ?>
                </button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-payment">View Payments</a>
                    <a href="<?php echo $siteurl; ?>find-payment-reference">Find Payment By Reference</a>
                    <a href="<?php echo $siteurl; ?>pending-refunds">Pending Refunds</a>
                    <a href="<?php echo $siteurl; ?>refund-requests">Refund Requests<?php if ($pendingRefundReqCount > 0) { ?> <span style="background:red; color:white; border-radius:10px; padding:1px 7px; font-size:10px;"><?php echo $pendingRefundReqCount; ?></span><?php } ?></a>
                </div>
            </div>


            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-denomination"> Denominations</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-book"></i> Reports</button>
                <div class="dropdown-content">

                    <a href="<?php echo $siteurl; ?>total-sales-report">Total Sales Report</a>

                    <a href="<?php echo $siteurl; ?>total-collections-report">Total Collections Report</a>

                    <a href="<?php echo $siteurl; ?>total-other-collections-report">Total Other Collections Report</a>
                    <a href="<?php echo $siteurl; ?>total-refund-report">Total Refund Report</a>

                    <a href="<?php echo $siteurl; ?>staff-sales-report">Staff Sales Report</a>
                    <a href="<?php echo $siteurl; ?>staff-sales-summary-report">Staff Sales Summary Report</a>

                    <a href="<?php echo $siteurl; ?>team-sales-report">Team Sales Report</a>
                    <a href="<?php echo $siteurl; ?>team-sales-summary-report">Team Sales Summary Report</a>
                    <a href="<?php echo $siteurl; ?>sales-commission-report">Sales Commission Report</a>
                    <a href="<?php echo $siteurl; ?>sales-remark-report">Sales Remark Report</a>

                    <a href="<?php echo $siteurl; ?>stock-reports">Stock Report</a>
                    <a href="<?php echo $siteurl; ?>stock-summary-reports">Stock Summary Report</a>

                    <a href="<?php echo $siteurl; ?>dispatch-report">Dispatch Report</a>
                    <a href="<?php echo $siteurl; ?>registration-report">Registration Report</a>
                    <a href="<?php echo $siteurl; ?>annualfee-report">Annual Fee Report</a>
                    <a href="<?php echo $siteurl; ?>roadworthiness-report">Roadworthiness Report</a>
                    <a href="<?php echo $siteurl; ?>insurance-report">Insurance Report</a>

                    <a href="<?php echo $siteurl; ?>receivables-report">Receivables Report</a>
                    <a href="<?php echo $siteurl; ?>outstanding-report">Outstanding Report</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-pie-chart"></i> Accounts</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-bankstatement">Bank Statements</a>
                    <a href="<?php echo $siteurl; ?>view-depositaccount">Deposit Accounts</a>
                    <a href="<?php echo $siteurl; ?>view-cash-verification">Cash Verify</a>
                    <a href="<?php echo $siteurl; ?>view-other-verification">Other Verify</a>
                </div>
            </div>
            <?php } elseif (preg_match('/recovery/', $_SESSION['user_level'])) { ?>
            <button class="dropbtn" onclick="location.href='<?php echo $siteurl; ?>'"><i class="fa fa-tachometer"></i>
                Dashboard</button>
            <button class="dropbtn"><i class="fa fa-motorcycle"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>available-products"> Available Products</a>
            </button>
            <button class="dropbtn"><i class="fa fa-share-square-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-dispatches"> Manage Dispatches</a>
            </button>
            <button class="dropbtn"><i class="fa fa-handshake-o"></i>
                <a style="color: white;" href="<?php echo $siteurl; ?>view-reg-handover"> Manage Hand-Overes</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-credit-card"></i> Payments</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>view-payment">View Payments</a>
                    <a href="<?php echo $siteurl; ?>find-payment-reference">Find Payment By Reference</a>
                </div>
            </div>

            <button class="dropbtn"><i class="fa fa-bar-chart"></i>
                <a style=" color: white;" href="<?php echo $siteurl; ?>view-denomination"> Denominations</a>
            </button>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-university"></i> LITUS Operations</button>
                <div class="dropdown-content">
                    <a href="<?php echo $siteurl; ?>sales-registration">Pending Registrations</a>
                    <a href="<?php echo $siteurl; ?>view-registration">Manage Registrations</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-annualfee">Manage AnnualFee</a>
                    <a href="<?php echo $siteurl; ?>view-roadworthiness">Manage Roadworthiness</a>
                    <a href="<?php echo $siteurl; ?>view-insurance">Manage Insurance</a>
                    <a href="<?php echo $siteurl; ?>view-violation">Manage Violation</a>
                    <hr>
                    <a href="<?php echo $siteurl; ?>view-ownershiptransfer">Manage Ownership Transfer</a>
                </div>
            </div>

            <div class="dropdown">
                <button class="dropbtn"><i class="fa fa-book"></i> Reports</button>
                <div class="dropdown-content">

                    <a href="<?php echo $siteurl; ?>total-sales-report">Total Sales Report</a>

                    <a href="<?php echo $siteurl; ?>total-collections-report">Total Collections Report</a>

                    <a href="<?php echo $siteurl; ?>total-other-collections-report">Total Other Collections Report</a>
                    <a href="<?php echo $siteurl; ?>total-refund-report">Total Refund Report</a>



                    <a href="<?php echo $siteurl; ?>staff-sales-report">Staff Sales Report</a>
                    <a href="<?php echo $siteurl; ?>staff-sales-summary-report">Staff Sales Summary Report</a>

                    <a href="<?php echo $siteurl; ?>team-sales-report">Team Sales Report</a>
                    <a href="<?php echo $siteurl; ?>team-sales-summary-report">Team Sales Summary Report</a>
                    <a href="<?php echo $siteurl; ?>sales-commission-report">Sales Commission Report</a>
                    <a href="<?php echo $siteurl; ?>sales-remark-report">Sales Remark Report</a>

                    <a href="<?php echo $siteurl; ?>stock-reports">Stock Report</a>
                    <a href="<?php echo $siteurl; ?>stock-summary-reports">Stock Summary Report</a>

                    <a href="<?php echo $siteurl; ?>dispatch-report">Dispatch Report</a>
                    <a href="<?php echo $siteurl; ?>registration-report">Registration Report</a>
                    <a href="<?php echo $siteurl; ?>annualfee-report">Annual Fee Report</a>
                    <a href="<?php echo $siteurl; ?>roadworthiness-report">Roadworthiness Report</a>
                    <a href="<?php echo $siteurl; ?>insurance-report">Insurance Report</a>

                    <a href="<?php echo $siteurl; ?>receivables-report">Receivables Report</a>
                    <a href="<?php echo $siteurl; ?>outstanding-report">Outstanding Report</a>

                </div>
            </div>

            <?php } else {} ?>

            <button class="dropbtn" onclick="location.href='<?php echo $siteurl; ?>logout'"><i class="fa fa-sign-out"></i>
                Logout</button>
        </div>
        <hr>
    </div>

    <?php
    if ($_GET['page'] == '') {
      if (preg_match('/root/', $_SESSION['user_level'])) {
        include 'modules/dashboards/root-dashboard.php';
      } elseif (preg_match('/admin/', $_SESSION['user_level'])) {
        include 'modules/dashboards/admin-dashboard.php';
      } elseif (preg_match('/supervisor/', $_SESSION['user_level'])) {
        include 'modules/dashboards/supervisor-dashboard.php';
      } elseif (preg_match('/sales/', $_SESSION['user_level'])) {
        include 'modules/dashboards/sales-dashboard.php';
      } elseif (preg_match('/service/', $_SESSION['user_level'])) {
        include 'modules/dashboards/service-dashboard.php';
      } elseif (preg_match('/finance/', $_SESSION['user_level'])) {
        include 'modules/dashboards/finance-dashboard.php';
      } else {
        include 'modules/dashboards/recovery-dashboard.php';
      }
    } elseif (isset($_GET['page'])) {
      $page = $_GET['page'];

      switch ($page) {
        case '':
          break;

        case 'logout':
          include 'logout.php';
          break;

        //Payments
        case 'pay_master':
          include 'modules/payments/pay_master.php';
          break;
        case 'pay_installment':
          include 'modules/payments/pay_installment.php';
          break;
        case 'due_old':
          include 'modules/payments/due_old.php';
          break;
        case 'view-payment':
          include 'modules/payments/view-payment.php';
          break;
        case 'find-payment-reference':
          include 'modules/payments/find-payment-reference.php';
          break;
        case 'view-approval-payment':
          include 'modules/payments/view-approval-payment.php';
          break;
        case 'approve-payment':
          include 'modules/payments/approve-payment.php';
          break;
        case 'pay_other_payment':
          include 'modules/payments/pay_other_payment.php';
          break;
        case 'pay_booking':
          include 'modules/payments/pay_booking.php';
          break;
        case 'payProductChange':
          include 'modules/payments/payProductChange.php';
          break;
        case 'diagnose-slip-paths':
          include 'modules/payments/diagnose-slip-paths.php';
          break;
        case 'fix-slip-paths':
          include 'modules/payments/fix-slip-paths.php';
          break;
        case 'delete_reciept_master':
          include 'modules/payments/delete_reciept_master.php';
          break;
        case 'edit_booking_pay':
          include 'modules/payments/edit_booking_pay.php';
          break;
        case 'edit_installment_pay':
          include 'modules/payments/edit_installment_pay.php';
          break;

        case 'stats':
          include 'modules/reports/stats.php';
          break;
        case 'register-customer':
          include 'modules/customers/register.php';
          break;
        case 'customer':
          include 'modules/customers/customer.php';
          break;
        case 'edit-customer':
          include 'modules/customers/edit-customer.php';
          break;
        case 'extend-expire-date':
          include 'modules/customers/extend-expire-date.php';
          break;
        case 'customer-pay-crosscheckmaster':
          include 'modules/customers/customer-pay-crosscheckmaster.php';
          break;

        case 'edit-customer-schema':
          include 'modules/customers/edit-customer-schema.php';
          break;
        case 'product-change':
          include 'modules/customers/customer-product-change.php';
          break;
        case 'model-change':
          include 'modules/customers/customer-model-change.php';
          break;

        case 'approval':
          include 'modules/customers/pending.php';
          break;
        case 'available-products':
          include 'modules/products/available-products.php';
          break;
        case 'pending-payments':
          include 'modules/customers/pending-payments.php';
          break;
        case 'create-installment':
          include 'modules/installment/add-installment.php';
          break;
        case 'quotation':
          include 'modules/products/quotation.php';
          break;
        case 'list-quote':
          include 'modules/products/list-quote.php';
          break;
        case 'generate-agreement':
          include 'modules/customers/generate-agreement.php';
          break;
        case 'view-data':
          include 'modules/full-map.php';
          break;

        //NORMAL SALES//
        case 'normal-cash-sales':
          include 'modules/sales/normal/normal-cash-sales.php';
          break;
        case 'normal-ijara-sales':
          include 'modules/sales/normal/normal-ijara-sales.php';
          break;
        //END NORMAL SALES//

        //CORPORATE SALES//
        case 'corporate-cash-sales':
          include 'modules/sales/corporate/corporate-cash-sales.php';
          break;
        case 'corporate-ijara-sales':
          include 'modules/sales/corporate/corporate-ijara-sales.php';
          break;
        //END CORPORATE SALES//

        //EXCHANGE SALES//
        case 'exchange-cash-sales':
          include 'modules/sales/exchange/exchange-cash-sales.php';
          break;
        case 'exchange-ijara-sales':
          include 'modules/sales/exchange/exchange-ijara-sales.php';
          break;
        //END EXCHANGE SALES//

        //FOC SALES//
        case 'foc-cash-sales':
          include 'modules/sales/foc/foc-cash-sales.php';
          break;
        //END FOC SALES//

        //TR SALES//
        case 'tr-cash-sales':
          include 'modules/sales/tr/tr-cash-sales.php';
          break;
        //END EXTRCHANGE SALES//

        case 'manage-bookings':
          include 'modules/sales/manage-bookings.php';
          break;
        case 'refund-bookings':
          include 'modules/sales/refund-bookings.php';
          break;
        case 'recall-product':
          include 'modules/sales/recall-product.php';
          break;
        case 'pending-refunds':
          include 'modules/sales/pending-refunds.php';
          break;
        case 'request-refund':
          include 'modules/sales/request-refund.php';
          break;
        case 'refund-requests':
          include 'modules/sales/refund-requests.php';
          break;
        case 'reject-refund-request':
          include 'modules/sales/reject-refund-request.php';
          break;
        case 'remove-bookings':
          include 'modules/sales/remove-bookings.php';
          break;

        case 'approve-bookings':
          include 'modules/sales/approve-bookings.php';
          break;
        case 'sign-agreement':
          include 'modules/sales/sign-agreement.php';
          break;

        //OPERATIONS//

        //Registrations
        case 'view-registration':
          include 'modules/registrations/view-registration.php';
          break;
        case 'add-registration':
          include 'modules/registrations/add-registration.php';
          break;
        case 'edit-registration':
          include 'modules/registrations/edit-registration.php';
          break;
        case 'delete-registration':
          include 'modules/registrations/delete-registration.php';
          break;
        case 'pending-annualfee':
          include 'modules/registrations/pending-annualfee.php';
          break;
        case 'pending-roadworthiness':
          include 'modules/registrations/pending-roadworthiness.php';
          break;
        case 'pending-insurance':
          include 'modules/registrations/pending-insurance.php';
          break;
        case 'sales-registration':
          include 'modules/registrations/sales-registration.php';
          break;
        //End Registrations

        //Start Registration HandOveres
        case 'view-reg-handover':
          include 'modules/reg_handovers/view-reg-handover.php';
          break;

        case 'create-reg-handover':
          include 'modules/reg_handovers/create-reg-handover.php';
          break;

        case 'create-reg-handover-quick':
          include 'modules/reg_handovers/create-reg-handover-quick.php';
          break;

        case 'delete-reg-handover':
          include 'modules/reg_handovers/delete-reg-handover.php';
          break;

        //Start Registration HandOveres

        //Ownershiptransfer
        case 'view-ownershiptransfer':
          include 'modules/ownershiptransfers/view-ownershiptransfer.php';
          break;
        case 'add-ownershiptransfer':
          include 'modules/ownershiptransfers/add-ownershiptransfer.php';
          break;
        case 'edit-ownershiptransfer':
          include 'modules/ownershiptransfers/edit-ownershiptransfer.php';
          break;
        case 'delete-ownershiptransfer':
          include 'modules/ownershiptransfers/delete-ownershiptransfer.php';
          break;
        //End Ownershiptransfer

        //AnnualFee
        case 'view-annualfee':
          include 'modules/operations/annualfee/view-annualfee.php';
          break;
        case 'add-annualfee':
          include 'modules/operations/annualfee/add-annualfee.php';
          break;

        case 'add-annualfee-direct':
          include 'modules/operations/annualfee/add-annualfee-direct.php';
          break;
        case 'edit-annualfee':
          include 'modules/operations/annualfee/edit-annualfee.php';
          break;
        case 'delete-annualfee':
          include 'modules/operations/annualfee/delete-annualfee.php';
          break;
        case 'renew-annualfee':
          include 'modules/operations/annualfee/renew-annualfee.php';
          break;
        //End AnnualFee

        //Roadworthiness
        case 'view-roadworthiness':
          include 'modules/operations/roadworthiness/view-roadworthiness.php';
          break;
        case 'add-roadworthiness':
          include 'modules/operations/roadworthiness/add-roadworthiness.php';
          break;
        case 'add-roadworthiness-direct':
          include 'modules/operations/roadworthiness/add-roadworthiness-direct.php';
          break;
        case 'edit-roadworthiness':
          include 'modules/operations/roadworthiness/edit-roadworthiness.php';
          break;
        case 'delete-roadworthiness':
          include 'modules/operations/roadworthiness/delete-roadworthiness.php';
          break;
        case 'renew-roadworthiness':
          include 'modules/operations/roadworthiness/renew-roadworthiness.php';
          break;
        //End Roadworthiness

        //Insurance
        case 'view-insurance':
          include 'modules/operations/insurance/view-insurance.php';
          break;
        case 'add-insurance':
          include 'modules/operations/insurance/add-insurance.php';
          break;
        case 'add-insurance-direct':
          include 'modules/operations/insurance/add-insurance-direct.php';
          break;
        case 'edit-insurance':
          include 'modules/operations/insurance/edit-insurance.php';
          break;
        case 'delete-insurance':
          include 'modules/operations/insurance/delete-insurance.php';
          break;
        case 'renew-insurance':
          include 'modules/operations/insurance/renew-insurance.php';
          break;
        //End Insurance

        //Violation
        case 'view-violation':
          include 'modules/violation/view-violation.php';
          break;
        case 'add-violation':
          include 'modules/violation/add-violation.php';
          break;
        case 'add-violation-direct':
          include 'modules/violation/add-violation-direct.php';
          break;

        case 'edit-violation':
          include 'modules/violation/edit-violation.php';
          break;
        case 'delete-violation':
          include 'modules/violation/delete-violation.php';
          break;
        //End Registrations

        //Dispatches
        case 'view-dispatches':
          include 'modules/dispatches/view-dispatches.php';
          break;
        case 'create-dispatch-note':
          include 'modules/dispatches/create-dispatch-note.php';
          break;
        case 'dispatch-release':
          include 'modules/dispatches/dispatch-release.php';
          break;
        //End Dispatches

        //Assign Products
        case 'view-assign-products':
          include 'modules/assign-products/view-assign-products.php';
          break;
        case 'view-remove-products':
          include 'modules/assign-products/view-remove-products.php';
          break;
        case 'assign-product':
          include 'modules/assign-products/assign-product.php';
          break;
        case 'remove-product':
          include 'modules/assign-products/remove-product.php';
          break;
        //End Assign Products

        //Promotions
        case 'view-promotions':
          include 'modules/promotions/view-promotions.php';
          break;
        case 'add-promotion':
          include 'modules/promotions/add-promotion.php';
          break;
        case 'edit-promotion':
          include 'modules/promotions/edit-promotion.php';
          break;
        case 'delete-promotion':
          include 'modules/promotions/delete-promotion.php';
          break;
        case 'detail-promotion':
          include 'modules/promotions/detail-promotion.php';
          break;
        //End Promotions

        //Add Promotions Models
        case 'add-promotion-model':
          include 'modules/promotions/promotion_models/add-promotion-model.php';
          break;
        case 'delete-promotion-model':
          include 'modules/promotions/promotion_models/delete-promotion-model.php';
          break;
        //End Promotions Models

        //Models
        case 'view-model':
          include 'modules/models/view-model.php';
          break;
        case 'add-model':
          include 'modules/models/add-model.php';
          break;
        case 'bulk-model':
          include 'modules/models/bulk-model.php';
          break;
        case 'edit-model':
          include 'modules/models/edit-model.php';
          break;
        case 'delete-model':
          include 'modules/models/delete-model.php';
          break;
        //End Models

        //Model Prices
        case 'detail-model':
          include 'modules/models/detail-model.php';
          break;
        case 'add-model_price':
          include 'modules/models/model_price/add-model_price.php';
          break;
        //End Model Prices

        //Shipmets
        case 'view-shipment':
          include 'modules/shipments/view-shipment.php';
          break;
        case 'add-shipment':
          include 'modules/shipments/add-shipment.php';
          break;
        case 'edit-shipment':
          include 'modules/shipments/edit-shipment.php';
          break;
        case 'delete-shipment':
          include 'modules/shipments/delete-shipment.php';
          break;
        case 'detail-shipment':
          include 'modules/shipments/detail-shipment.php';
          break;
        //End Shipmets

        //Shipmets Products
        case 'add-shipment-product':
          include 'modules/shipments/shipment_products/add-shipment-product.php';
          break;
        case 'edit-shipment-product':
          include 'modules/shipments/shipment_products/edit-shipment-product.php';
          break;
        case 'bulk-shipment-product':
          include 'modules/shipments/shipment_products/bulk-shipment-product.php';
          break;
        case 'delete-shipment-product':
          include 'modules/shipments/shipment_products/delete-shipment-product.php';
          break;
        //End Shipmets Products

        //REPORTS//////////////////////////////

        case 'shipment-report':
          include 'modules/reports/shipment-report.php';
          break;
        case 'total-sales-report':
          include 'modules/reports/total-sales-report.php';
          break;
        case 'total-collections-report':
          include 'modules/reports/total-collections-report.php';
          break;
        case 'total-refund-report':
          include 'modules/reports/total-refund-report.php';
          break;
        case 'total-other-collections-report':
          include 'modules/reports/total-other-collections-report.php';
          break;
        case 'staff-sales-report':
          include 'modules/reports/-sales-report.php';
          break;
        case 'staff-sales-summary-report':
          include 'modules/reports/-sales-summary-report.php';
          break;
        case 'team-sales-report':
          include 'modules/reports/team-sales-report.php';
          break;
        case 'team-sales-summary-report':
          include 'modules/reports/team-sales-summary-report.php';
          break;
        case 'stock-reports':
          include 'modules/reports/stock-reports.php';
          break;
        case 'stock-summary-reports':
          include 'modules/reports/stock-summary-reports.php';
          break;
        case 'dispatch-report':
          include 'modules/reports/dispatch-report.php';
          break;
        case 'registration-report':
          include 'modules/reports/registration-report.php';
          break;
        case 'annualfee-report':
          include 'modules/reports/annualfee-report.php';
          break;
        case 'roadworthiness-report':
          include 'modules/reports/roadworthiness-report.php';
          break;
        case 'insurance-report':
          include 'modules/reports/insurance-report.php';
          break;
        case 'receivables-report':
          include 'modules/reports/receivables-report.php';
          break;
        case 'sales-commission-report':
          include 'modules/reports/sales-commission-report.php';
          break;
        case 'outstanding-report':
          include 'modules/reports/outstanding-report.php';
          break;
        case 'sales-remark-report':
          include 'modules/reports/sales-remark-report.php';
          break;

        case 'edit-installment':
          if (preg_match('/root/', $_SESSION['user_level']) or preg_match('/admin/', $_SESSION['user_level']) or preg_match('/recovery/', $_SESSION['user_level'])) {
            include 'modules/installment/edit.php';
          }
          break;

        case 'view-products':
          include 'modules/products/view-products.php';
          break;

        case 'add-product':
          include 'modules/products/add-product.php';
          break;

        case 'edit-product':
          include 'modules/products/edit-product.php';
          break;

        case 'delete-product':
          include 'modules/products/delete-product.php';
          break;

        case 'sms':
          include 'modules/extras/sms.php';
          break;

        case 'custom-report':
          include 'modules/reports/custom-report.php';
          break;

        case 'change-pass':
          include 'modules/extras/changepass.php';
          break;

        //PRINT-TEMPLATES//
        case 'print_reciept':
          include 'modules/print-templates/print_reciept.php';
          break;
        case 'print_reciept_master':
          include 'modules/print-templates/print_reciept_master.php';
          break;
        case 'print-dispatch-note':
          include 'modules/print-templates/print-dispatch-note.php';
          break;
        case 'print_quotation':
          include 'modules/print-templates/print_quotation.php';
          break;
        case 'print_cross':
          include 'modules/print-templates/print_cross.php';
          break;
        case 'print_denomination':
          include 'modules/print-templates/print_denomination.php';
          break;
        case 'print_reghandover':
          include 'modules/print-templates/print-reghandover.php';
          break;

        //SETTINGS

        //USERS
        case 'view-user':
          include 'modules/settings/users/view-user.php';
          break;
        case 'add-user':
          include 'modules/settings/users/add-user.php';
          break;
        case 'edit-user':
          include 'modules/settings/users/edit-user.php';
          break;
        case 'reset-password':
          include 'modules/settings/users/reset-password.php';
          break;
        //USERS

        //LOCATION
        case 'view-location':
          include 'modules/settings/locations/view-location.php';
          break;
        case 'add-location':
          include 'modules/settings/locations/add-location.php';
          break;
        case 'edit-location':
          include 'modules/settings/locations/edit-location.php';
          break;
        //LOCATION

        //DENOMINATION
        case 'view-denomination':
          include 'modules/denominations/view-denomination.php';
          break;
        case 'add-denomination':
          include 'modules/denominations/add-denomination.php';
          break;
        case 'delete-denomination':
          include 'modules/denominations/delete-denomination.php';
          break;
        //DENOMINATION

        //BANK STATEMENT
        case 'view-bankstatement':
          include 'modules/accounts/bank-statements/view-bankstatement.php';
          break;
        case 'add-bankstatement':
          include 'modules/accounts/bank-statements/add-bankstatement.php';
          break;
        case 'edit-bankstatement':
          include 'modules/accounts/bank-statements/edit-bankstatement.php';
          break;
        case 'add-bankstatement-bulk':
          include 'modules/accounts/bank-statements/add-bankstatement-bulk.php';
          break;
        case 'autoverify-bankstatement':
          include 'modules/accounts/bank-statements/autoverify-bankstatement.php';
          break;
        case 'delete-bankstatement-bulk':
          include 'modules/accounts/bank-statements/delete-bankstatement-bulk.php';
          break;
        case 'check-upload-status':
          include 'modules/accounts/bank-statements/check-upload-status.php';
          break;
        case 'check-date-formats':
          include 'modules/accounts/bank-statements/check-date-formats.php';
          break;
        case 'delete-corrupted-dates':
          include 'modules/accounts/bank-statements/delete-corrupted-dates.php';
          break;
        case 'delete-bankstatement':
          include 'modules/accounts/bank-statements/delete-bankstatement.php';
          break;
        //BANK STATEMENT

        //DEPOSIT ACCOUNT
        case 'view-depositaccount':
          include 'modules/accounts/deposit-accounts/view-depositaccount.php';
          break;
        case 'add-depositaccount':
          include 'modules/accounts/deposit-accounts/add-depositaccount.php';
          break;
        case 'edit-depositaccount':
          include 'modules/accounts/deposit-accounts/edit-depositaccount.php';
          break;
        case 'delete-depositaccount':
          include 'modules/accounts/deposit-accounts/delete-depositaccount.php';
          break;
        //DEPOSIT ACCOUNT

        //VERIFCATION
        case 'view-cash-verification':
          include 'modules/accounts/verifications/view-cash-verification.php';
          break;
        case 'view-other-verification':
          include 'modules/accounts/verifications/view-other-verification.php';
          break;
        case 'verify-other':
          include 'modules/accounts/verifications/verify-other.php';
          break;
        //VERIFCATION

        //FINANCERS
        case 'view-financer':
          include 'modules/settings/financers/view-financer.php';
          break;
        case 'add-financers':
          include 'modules/settings/financers/add-financer.php';
          break;
        case 'edit-financers':
          include 'modules/settings/financers/edit-financer.php';
          break;
        //FINANCERS

        //BLACKLISTS
        case 'view-blacklist':
          include 'modules/settings/blacklists/view-blacklist.php';
          break;
        case 'add-blacklist':
          include 'modules/settings/blacklists/add-blacklist.php';
          break;
        case 'edit-blacklist':
          include 'modules/settings/blacklists/edit-blacklist.php';
          break;
        case 'delete-blacklist':
          include 'modules/settings/blacklists/delete-blacklist.php';
          break;
        //BLACKLISTS

        case 'pay-sync':
          include 'pay-sync.php';
          break;

        default:
      }
    } else {
      $page = '';
    }

    //Automatic make expired booking pending
    $expireQuery = "SELECT mem.id as memberId, mem.id_no, mem.fullname, mempro.member_product_id, mempro.product_id, mem.sale_type, mem.status,
    DATE(mem.booking_expire_date) as expireDate,
    DATE(now()) as todayDate,
    IFNULL(pay.amount, 0) as paidAmount
    FROM members as mem
    JOIN member_products as mempro on mem.id = mempro.member_id
    LEFT JOIN payments as pay on mempro.member_id = pay.user
    WHERE mem.status IN ('pending') AND
    mem.sale_type IN ('fullcash', 'installment') AND
    DATE(mem.booking_expire_date) < DATE(now()) AND
    IFNULL(pay.amount, 0) = 0
    GROUP BY mem.id
    ORDER BY DATE(mem.booking_expire_date)
    LIMIT 100";

    $expireSql = $db->prepare($expireQuery);
    $expireSql->execute();
    $expireCount = $expireSql->rowCount();

    if ($expireCount > 0) {
      $expireRows = $expireSql->fetchAll(PDO::FETCH_ASSOC);
      foreach ($expireRows as $expireRows) {
        try {
          $bookingQuery = 'UPDATE members SET status=:member_status WHERE id=:member_id';
          $bookingSql = $db->prepare($bookingQuery);
          $bookingSql->execute([
            ':member_status' => 'expired',
            ':member_id' => $expireRows['memberId'],
          ]);

          $remarkQuery = 'INSERT INTO remarks(remarks, created_date, created_by, member_id) VALUES (:remarks, :created_date, :created_by, :member_id)';
          $remarkSql = $db->prepare($remarkQuery);
          $remarkSql->execute([
            ':remarks' => 'The booking has expired as the expiration date has passed without receiving payment.',
            ':created_date' => date('Y-m-d H:i:s'),
            ':created_by' => 'SYSTEM',
            ':member_id' => $expireRows['memberId'],
          ]);

          $productQuery = 'UPDATE products SET status=:pro_status, booked=:pro_booked, booked_date=:pro_booked_date, user=:pro_user WHERE id=:product_id AND user=:member_id';
          $productSql = $db->prepare($productQuery);
          $productSql->execute([
            ':pro_status' => 'available',
            ':pro_booked' => 'no',
            ':pro_booked_date' => null,
            ':pro_user' => null,
            ':member_id' => $expireRows['memberId'],
            ':product_id' => $expireRows['product_id'],
          ]);
        } catch (PDOException $e) {
          echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
        }
      }
    }
    ?>

    <div class="login-footer noPrint">
        <p class="text-center">Copyright © 2023 LITUS GROUP. All Rights Reserved. | Powered By LITUS IT </p>
    </div>


</body>

</html>
