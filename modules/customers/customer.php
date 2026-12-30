<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        .card-container {
            display: flex;
            justify-content: space-evenly;
            flex-wrap: nowrap;
            font-size: 14px;
        }

        .card {
            height: 120px;
            padding: 10px;
            width: 400px;
            margin: 10px;
            background-color: rgb(235 235 235);
            box-shadow: 0 0 2px rgb(157 157 157);
        }
    </style>
</head>

<body>
    <?php
    if (!defined('direct')) {
      die('Sprry');
    }

    try {
      // syncCustomerPayments($db, $_GET['id']);

      $memberQuery = "SELECT mem.*, modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, loc.name as location, staff.fullname as staffname, cop.financer_name, cop.extendable,
        pro.id as product_id, pro.engine_no, pro.frame_no, pro.conditions, pro.color, pro.name as model, pro.registration_number, mem.released_date, mem.dispatched_date, mem.released, mem.released,
        rel_staff.fullname as rel_staff,
        dis_staff.fullname as dis_staff,
        colpo.name as collection_point,
        plan.name as ijara_plan_name, plan.code as ijara_plan_code
        FROM members as mem
        LEFT JOIN model_prices as modlp on mem.model_price_id  = modlp.model_price_id
        LEFT JOIN models as modl on modlp.model_id = modl.model_id
        LEFT JOIN member_products as mempro on mem.id = mempro.member_id
        LEFT JOIN products as pro on mempro.product_id = pro.id
        LEFT JOIN locations as loc on mem.agent_id = loc.id
        LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
        LEFT JOIN locations as colpo on mem.collection_point = colpo.id
        LEFT JOIN sales_staff as rel_staff on mem.released_by = rel_staff.id
        LEFT JOIN sales_staff as dis_staff on mem.dispatched_by = dis_staff.id
        LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
        LEFT JOIN ijara_plans as plan on mem.ijara_plan_id = plan.plan_id
        WHERE mem.id=:member_id";

      $memberSql = $db->prepare($memberQuery);
      $memberSql->execute([':member_id' => $_GET['id']]);
      $memberCount = $memberSql->rowCount();

      if ($memberCount == 0) {
        echo "<div class='alert-box alert'>Sorry Customer not found</div>";
      } else {
        $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($memberRows as $memberRows) { ?>
                <div class='large-12 columns'>
                    <h3><i class='fa fa-users'></i> CUS-<?php echo sprintf('%06d', $_GET['id']); ?></h3>

                    <div class="card-container">
                        <fieldset style="width: 100%;">
                            <legend>CUSTOMER DETAILS</legend>
                            <hr>
                            <span>Name : <b><?php echo $memberRows['fullname']; ?></b></span><br>
                            <span>Contact # : <b><?php echo $memberRows['contact_no']; ?></b></span><br>
                            <span>ID Card # : <b><?php echo $memberRows['id_no']; ?></b></span><br>
                            <span>Address : <b><?php echo $memberRows['address']; ?></b></span>
                            <?php if ($memberRows['sale_type'] == 'installment' && !empty($memberRows['ijara_plan_name'])) { ?>
                                <br>
                                <span style="display:inline-block; margin-top:8px; padding:6px 12px; background:linear-gradient(90deg,#f7971e,#ffd200); color:#1a1a1a; font-weight:bold; border-radius:4px; box-shadow:0 1px 3px rgba(0,0,0,0.25); text-transform:uppercase; letter-spacing:0.5px;">
                                    <i class="fa fa-star" aria-hidden="true"></i>
                                    Ijara Plan: <?php echo htmlspecialchars($memberRows['ijara_plan_name']); ?>
                                </span>
                            <?php } ?>
                        </fieldset>

                        <fieldset style="width: 100%;">
                            <legend>ALTERNATIVE DETAILS</legend>
                            <hr>
                            <span>Name : <b><?php echo $memberRows['alternative_name']; ?></b></span><br>
                            <span>Contact # : <b><?php echo $memberRows['alternative_contact']; ?></b></span><br>
                            <span>ID Card # : <b><?php echo $memberRows['alternative_id']; ?></b></span><br>
                            <span>Relationship : <b><?php echo $memberRows['alternative_relationship']; ?></b></span>
                        </fieldset>
                        <?php if ($memberRows['sale_type'] == 'installment') { ?>
                            <fieldset style="width: 100%;">
                                <legend>GUARANTOR DETAILS</legend>
                                <hr>
                                <span>Name : <b><?php echo $memberRows['guarantor_name']; ?></b></span><br>
                                <span>Contact # : <b><?php echo $memberRows['guarantor_contact']; ?></b></span><br>
                                <span>ID Card # : <b><?php echo $memberRows['guarantor_id']; ?></b></span><br>
                                <span>Address : <b><?php echo $memberRows['guarantor_address']; ?></b></span>
                            </fieldset>
                        <?php } ?>
                        <fieldset style="width: 100%;">
                            <legend>BOOKING/TEAM/REFERRAL DETAILS</legend>
                            <hr>
                            <span>Booked Date :
                                <b><?php echo date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])); ?></b></span><br>
                            <span>Booked By : <b><?php echo $memberRows['staffname']; ?></b></span><br>
                            <span>Team : <b><?php echo $memberRows['team_name']; ?></b></span><br>
                            <span>Referral : <b><?php echo $memberRows['staff_referral']; ?></b></span><br>
                            <span>Showroom : <b><?php echo $memberRows['location']; ?></b></span>
                        </fieldset>
                        <fieldset style="width: 100%;">
                            <legend>ACTIONS:</legend>
                            <hr>
                            <?php
                            echo " <a class='tiny button radius success' href='" . $siteurl . 'pay-sync/' . $memberRows['id'] . "'><i class='fa fa-crosshairs' aria-hidden='true'></i> Pay Sync</a>";

                            if (preg_match('/root/', $_SESSION['user_level'])) {
                              echo " <a class='tiny button radius alert' href='" . $siteurl . 'customer-pay-crosscheckmaster/' . $memberRows['id'] . "'><i class='fa fa-crosshairs' aria-hidden='true'></i> Cross Check Master</a>";
                            }

                            if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'approved' || $memberRows['status'] == 'booked' || $memberRows['status'] == 'agreement_signed' || $memberRows['status'] == 'awaiting_refund') {
                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/finance/', $_SESSION['user_level'])) {
                                if ($memberRows['status'] != 'awaiting_refund') {
                                  echo " <a class='tiny button radius alert' href='" .
                                    $siteurl .
                                    'product-change/' .
                                    $memberRows['id'] .
                                    "'><i class='fa fa-exchange' aria-hidden='true'></i> Product Change</a>
                                       <a class='tiny button radius alert' href='" .
                                    $siteurl .
                                    'remove-bookings/' .
                                    $memberRows['id'] .
                                    "'><i class='fa fa-trash' aria-hidden='true'></i> Remove</a>";

                                  if (!empty($memberRows['member_product_id'])) {
                                    echo " <a class='tiny button radius alert' href='" . $siteurl . 'remove-product/' . $memberRows['member_product_id'] . "'><i class='fa fa-bicycle' aria-hidden='true'></i> Remove Product</a>";
                                  }
                                }

                                if (preg_match('/root|admin/', $_SESSION['user_level']) && !empty($memberRows['member_product_id']) && $memberRows['status'] != 'awaiting_refund' && $memberRows['status'] != 'refunded' && $memberRows['status'] != 'sold') {
                                  echo " <a class='tiny button radius warning' href='" . $siteurl . 'recall-product/' . $memberRows['id'] . "'><i class='fa fa-bicycle' aria-hidden='true'></i> Recall Product</a>";
                                }

                                if (preg_match('/root|admin|supervisor/', $_SESSION['user_level']) && $memberRows['status'] != 'refunded') {
                                  echo " <a class='tiny button radius warning' href='" . $siteurl . 'request-refund/' . $memberRows['id'] . "'><i class='fa fa-undo' aria-hidden='true'></i> Request Refund</a>";
                                }
                                if (preg_match('/root|finance/', $_SESSION['user_level'])) {
                                  echo " <a class='tiny button radius alert' href='" . $siteurl . 'refund-bookings/' . $memberRows['id'] . "'><i class='fa fa-undo' aria-hidden='true'></i> Refund</a>";
                                }
                              }

                              echo " <a class='tiny button radius primary' href='" .
                                $siteurl .
                                'edit-customer/' .
                                $memberRows['id'] .
                                "'><i class='fa fa-pencil' aria-hidden='true'></i> Edit Customer</a>
                                <a class='tiny button radius success' href='" .
                                $siteurl .
                                'print_quotation/' .
                                $memberRows['id'] .
                                "'><i class='fa fa-print' aria-hidden='true'></i> Print Quote</a>";

                              if ($memberRows['type'] == 'corporate') {
                                if ($memberRows['extendable'] == 'yes') {
                                  echo " <a class='tiny button radius info' href='" . $siteurl . 'extend-expire-date/' . $memberRows['id'] . "'><i class='fa fa-calendar' aria-hidden='true'></i> Extend Booking</a>";
                                } else {
                                  echo "<br><span style='color: red; font-size: smaller;'>Sorry!, {$memberRows['financer_name']} cannot be extended.</span>";
                                }

                                if ($memberRows['status'] == 'booked') {
                                  echo " <a class='tiny button radius success' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'><i class='fa fa-calendar' aria-hidden='true'></i> Approve</a>";
                                }
                              } else {
                                if ($memberRows['status'] == 'pending' || $memberRows['status'] == 'booked') {
                                  echo " <a class='tiny button radius success' href='" . $siteurl . 'approve-bookings/' . $memberRows['id'] . "'><i class='fa fa-calendar' aria-hidden='true'></i> Approve</a>";
                                }
                              }
                            }

                            echo " <a class='tiny button radius primary' href='" . $siteurl . 'edit-customer/' . $memberRows['id'] . "'><i class='fa fa-pencil' aria-hidden='true'></i> Edit Customer</a>";

          // else {
          //     echo " <a class='tiny button radius primary' href='" . $siteurl . "edit-customer/" . $memberRows['id'] . "'><i class='fa fa-pencil' aria-hidden='true'></i> Edit Customer</a>";
          //     if ($memberRows['type'] == 'corporate') {
          //         if ($memberRows['extendable'] == 'yes') {
          //             echo " <a class='tiny button radius info' href='" . $siteurl . "extend-expire-date/" . $memberRows['id'] . "'><i class='fa fa-calendar' aria-hidden='true'></i> Extend Booking</a>";
          //         } else {
          //             echo "<br><span style='color: red; font-size: smaller;'>Sorry!, {$memberRows['financer_name']} cannot be extended.</span>";
          //         }
          //     }
          // }
          ?>
                        </fieldset>
                    </div>
                    <?php if (empty($memberRows['member_product_id']) && $memberRows['type'] == 'normal') {
                      if ($memberRows['sale_type'] == 'fullcash') {
                        echo "<div class='alert-box' style='background-color: red; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - DETAILS OF {$memberRows['type']} {$memberRows['sale_type']} SALES</span><span style='float: right;'>STATUS - {$memberRows['status']} | (NO PRODUCT ASSIGNED YET)</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Model:</td>
                            <td style='text-align:right;'>Cycle Price:</td>
                            <td style='text-align:right;'>Max Discount:</td>
                            <td style='text-align:right;'>Special Discount:</td>
                            <td style='text-align:right;'>Total:</td>
                            <td>Taken By:</td>
                            <td style='text-align:right;'>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td style='color: blue; font-weight: bold;'>{$memberRows['model_name']}</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);

                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;
                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } else {
                        echo "<div class='alert-box' style='background-color: red; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']} {$memberRows['financer_name']}";
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales</span><span style='float: right;'>STATUS - {$memberRows['status']} | (NO PRODUCT ASSIGNED YET)</span></div>";

                        echo "<table class='large-12 columns'>";
                        echo "<thead>
                            <tr>
                            <td>Model</td>
                            <td style='text-align:right;'>Price</td>
                            <td style='text-align:right;'>Max. Discount</td>
                            <td style='text-align:right;'>Spec. Discount</td>
                            <td style='text-align:right;'>Min. Advance</td>
                            <td style='text-align:right;'>Deal Amount</td>
                            <td style='text-align:right;'>Duration</td>
                            <td style='text-align:right;'>Monthly Pay</td>
                            <td style='text-align:right;'>Deal Balance</td>
                            <td style='text-align:right;'>Adavance Bal.</td>
                            <td>Booked Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Pay</td>
                            </tr>
                            </thead>";

                        echo "<td style='color: blue; font-weight: bold;'>{$memberRows['model_name']}</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $paySumQuery = "SELECT sum(amount) as amount
                            FROM payments
                            WHERE (type='first' OR type='bookingfee' OR type='additionaladvance') AND user=:member_id
                            LIMIT 1";

                        $paySumSql = $db->prepare($paySumQuery);
                        $paySumSql->execute([':member_id' => $_GET['id']]);
                        $paidTotal = (float) $paySumSql->fetch(PDO::FETCH_OBJ)->amount;
                        echo "<td style='text-align:right;'>" . number_format($paidTotal, 2) . '</td>';

                        $subTotal = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']) - $paidTotal;

                        $installmentCharge = 0;
                        if ($memberRows['financial_charge'] == 'yes') {
                          $installmentCharge = $subTotal * 0.025;
                        }

                        $totalInstallmentCharge = $installmentCharge * $memberRows['installment_duration'];
                        $monthlyInstallment = $memberRows['installment_duration'] * $installmentCharge;
                        $finalPrice = $totalInstallmentCharge + $subTotal;
                        $monthlyPaymentFinal = $finalPrice / $memberRows['installment_duration'];

                        echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['installment_duration'], 0) . '</td>';

                        echo "<td style='text-align:right;'>" . number_format($monthlyPaymentFinal, 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and (type = 'first' || type = 'bookingfee' || type = 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];

                        $balance = $price - $paid;
                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</tr>';
                        echo '</table>';
                      }
                    } else {
                      if ($memberRows['type'] == 'normal' && $memberRows['sale_type'] == 'fullcash') {
                        echo "<div class='alert-box' style='background-color: green; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        if ($memberRows['financer_name'] != '') {
                          echo " ({$memberRows['financer_name']}) ";
                        }
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } elseif ($memberRows['type'] == 'normal' && $memberRows['sale_type'] == 'installment') {
                        $installmentQuery = 'SELECT * FROM installments WHERE user=:member_id';
                        $installmentSql = $db->prepare($installmentQuery);
                        $installmentSql->execute([':member_id' => $_GET['id']]);
                        $installmentCount = $installmentSql->rowCount();

                        if ($installmentCount > 0) {
                          $installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
                          foreach ($installmentRows as $installmentRows) {
                            $d1 = new DateTime($memberRows['released_date']);
                            $d2 = new DateTime();
                            $d3 = $d1->diff($d2);
                            $d4 = $d3->y * 12 + $d3->m;

                            if ($d4 > $installmentRows['duration']) {
                              echo "<div class='alert-box' style='background-color: red; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']} {$memberRows['financer_name']}";
                              echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                                        <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span> | " .
                                $d4 .
                                " Months (Expired)
                                        </div>";
                            } else {
                              echo "<div class='alert-box' style='background-color: blue; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']} {$memberRows['financer_name']}";
                              echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                                        <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span> | " .
                                $d4 .
                                " Months Old
                                        </div>";
                            }

                            echo "<table class='large-12 columns'>";
                            echo "<thead>
                                    <tr>
                                    <td>Product</td>
                                    <td>Price</td>
                                    <td>Max. Discount</td>
                                    <td>Spec. Discount</td>
                                    <td>Min. Advance</td>
                                    <td>Deal Amount</td>
                                    <td>Duration</td>
                                    <td>Deal Balance</td>
                                    <td>Monthly Pay</td>
                                    <td>Booked Date</td>
                                    <td>Start Date</td>
                                    <td>Due Date:</td>
                                    <td>Status:</td>
                                    <td>Pay</td>
                                    </tr>
                                    </thead>";

                            echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                            echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                            echo "<td style='text-align:right;'>" . number_format($installmentRows['first_payment'], 2) . '</td>';

                            $subTotal = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $installmentRows['first_payment']);
                            $installmentCharge = 0;
                            if ($memberRows['financial_charge'] == 'yes') {
                              $installmentCharge = $subTotal * 0.025;
                            }

                            $totalInstallmentCharge = $installmentCharge * $installmentRows['duration'];
                            $monthlyInstallment = $installmentRows['duration'] * $installmentCharge;
                            $finalPrice = $totalInstallmentCharge + $subTotal;

                            echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['duration'], 0) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['balance'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['monthly_payment'], 2) . '</td>';

                            echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                            echo '<td>' . date('Y-m-d H:i:s', strtotime($installmentRows['date'])) . '</td>';
                            echo "<td id='next_due_date:" . $installmentRows['id'] . "'>" . $installmentRows['next_due_date'] . '</td>';

                            if ($memberRows['status'] == 'sold') {
                              echo "<td><span class='radius success label'>SOLD</span></td>";
                            } elseif ($memberRows['status'] == 'agreement_signed') {
                              echo "<td><span class='radius success label'>SIGNED</span></td>";
                            } elseif ($memberRows['status'] == 'approved') {
                              echo "<td><span class='radius success label'>APPROVED</span></td>";
                            } elseif ($memberRows['status'] == 'booked') {
                              echo "<td><span class='radius warning label'>BOOKED</span></td>";
                            } elseif ($memberRows['status'] == 'pending') {
                              echo "<td><span class='radius alert label'>PENDING</span></td>";
                            } elseif ($memberRows['status'] == 'refunded') {
                              echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                            } elseif ($memberRows['status'] == 'expired') {
                              echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                            } else {
                              echo "<td class='right'></td>";
                            }

                            if ($installmentRows['balance'] > 0) {
                              echo '<td>';
                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_installment/' .
                                  $_GET['id'] .
                                  '/' .
                                  $installmentRows['id'] .
                                  "' class='label radius alert'>Pay</a>
                                            <a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_installment/' .
                                  $_GET['id'] .
                                  '/' .
                                  $installmentRows['id'] .
                                  "' class='label radius alert'>Pay</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            } else {
                              echo '<td>';

                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            }
                            echo '</tr>';
                            echo '</table>';
                          }
                        } else {
                          echo "<div class='alert-box' style='background-color: blue; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']} {$memberRows['financer_name']}";
                          echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                                <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                          echo "<table class='large-12 columns'>";
                          echo "<thead>
                                <tr>
                                <td>Product</td>
                                <td>Price</td>
                                <td>Max. Discount</td>
                                <td>Spec. Discount</td>
                                <td>Min. Advance</td>
                                <td>Deal Amount</td>
                                <td>Duration</td>
                                <td>Monthly Pay</td>
                                <td>Deal Balance</td>
                                <td>Adavance Bal.</td>
                                <td>Booked Date:</td>
                                <td>Expire Date:</td>
                                <td>Status:</td>
                                <td>Pay</td>
                                </tr>
                                </thead>";
                          echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                          echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                          $paySumQuery = "SELECT sum(amount) as amount FROM payments
                                WHERE (type='first' OR type='bookingfee' OR type='additionaladvance') AND user=:member_id
                                LIMIT 1";
                          $paySumSql = $db->prepare($paySumQuery);
                          $paySumSql->execute([':member_id' => $_GET['id']]);
                          $paidTotal = (float) $paySumSql->fetch(PDO::FETCH_OBJ)->amount;
                          echo "<td style='text-align:right;'>" . number_format($paidTotal, 2) . '</td>';

                          $subTotal = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']) - $paidTotal;

                          $installmentCharge = 0;
                          if ($memberRows['financial_charge'] == 'yes') {
                            $installmentCharge = $subTotal * 0.025;
                          }

                          $totalInstallmentCharge = $installmentCharge * $memberRows['installment_duration'];
                          $monthlyInstallment = $memberRows['installment_duration'] * $installmentCharge;
                          $finalPrice = $totalInstallmentCharge + $subTotal;
                          $monthlyPaymentFinal = $finalPrice / $memberRows['installment_duration'];

                          echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['installment_duration'], 0) . '</td>';

                          echo "<td style='text-align:right;'>" . number_format($monthlyPaymentFinal, 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';

                          $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                          $payQuery = "SELECT sum(amount) as paidAmount
                                FROM payments
                                WHERE user=:member_id and (type = 'first' || type = 'bookingfee' || type = 'additionaladvance')
                                LIMIT 1";
                          $paySql = $db->prepare($payQuery);
                          $paySql->execute([':member_id' => $memberRows['id']]);
                          $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                          $paid = (float) $payRows['paidAmount'];

                          $balance = $price - $paid;
                          echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                          echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                          echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                          if ($memberRows['status'] == 'sold') {
                            echo "<td><span class='radius success label'>SOLD</span></td>";
                          } elseif ($memberRows['status'] == 'agreement_signed') {
                            echo "<td><span class='radius success label'>SIGNED</span></td>";
                          } elseif ($memberRows['status'] == 'approved') {
                            echo "<td><span class='radius success label'>APPROVED</span></td>";
                          } elseif ($memberRows['status'] == 'booked') {
                            echo "<td><span class='radius warning label'>BOOKED</span></td>";
                          } elseif ($memberRows['status'] == 'pending') {
                            echo "<td><span class='radius alert label'>PENDING</span></td>";
                          } elseif ($memberRows['status'] == 'refunded') {
                            echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                          } elseif ($memberRows['status'] == 'expired') {
                            echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                          } else {
                            echo "<td class='right'></td>";
                          }

                          if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                            echo '<td>';
                            if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                              echo "<a href='" .
                                $siteurl .
                                'pay_booking/' .
                                $_GET['id'] .
                                "' class='label radius success'>Pay</a>
                                            <a href='" .
                                $siteurl .
                                'edit-customer-schema/' .
                                $memberRows['id'] .
                                "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            } else {
                              echo "<a href='" .
                                $siteurl .
                                'pay_booking/' .
                                $_GET['id'] .
                                "' class='label radius success'>Pay</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            }
                            echo '</td>';
                          } else {
                            echo '<td>';
                            if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                              echo "<a href='" .
                                $siteurl .
                                'edit-customer-schema/' .
                                $memberRows['id'] .
                                "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            } else {
                              echo "<a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            }
                            echo '</td>';
                          }
                          echo '</tr>';
                          echo '</table>';
                        }
                      } elseif ($memberRows['type'] == 'corporate' && $memberRows['sale_type'] == 'fullcash') {
                        echo "<div class='alert-box' style='background-color: purple; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales ({$memberRows['financer_name']})</span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'expired') {
                          if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                            if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                              echo "<a href='" .
                                $siteurl .
                                'pay_booking/' .
                                $_GET['id'] .
                                "' class='label radius success'>Pay</a>
                                        <a href='" .
                                $siteurl .
                                'edit-customer-schema/' .
                                $memberRows['id'] .
                                "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                        <a  href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            } else {
                              echo "<a href='" .
                                $siteurl .
                                'pay_booking/' .
                                $_GET['id'] .
                                "' class='label radius success'>Pay</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            }
                          } else {
                            if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                              echo "<a href='" .
                                $siteurl .
                                'edit-customer-schema/' .
                                $memberRows['id'] .
                                "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                        <a  href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            } else {
                              echo "<a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            }
                          }
                        } else {
                          echo "<td><a href='" .
                            $siteurl .
                            'api.php?type=viewPayments&id=' .
                            $_GET['id'] .
                            "' class='label radius primary payments'>View</a>
                                    <a href='" .
                            $siteurl .
                            'api.php?type=viewMasterPayments&id=' .
                            $_GET['id'] .
                            "' class='label radius primary payments'>View Master</a></td>";
                        }

                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } elseif ($memberRows['type'] == 'corporate' && $memberRows['sale_type'] == 'installment') {
                        $installmentQuery = 'SELECT * FROM installments WHERE user=:member_id';
                        $installmentSql = $db->prepare($installmentQuery);
                        $installmentSql->execute([':member_id' => $_GET['id']]);
                        $installmentCount = $installmentSql->rowCount();

                        if ($installmentCount > 0) {
                          $installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
                          foreach ($installmentRows as $installmentRows) {
                            $d1 = new DateTime($memberRows['released_date']);
                            $d2 = new DateTime();
                            $d3 = $d1->diff($d2);
                            $d4 = $d3->y * 12 + $d3->m;

                            if ($d4 > $installmentRows['duration']) {
                              echo "<div class='alert-box' style='background-color: purple; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']}";
                              echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales ({$memberRows['financer_name']})</span>
                                        <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span> | " .
                                $d4 .
                                " Months (Expired)
                                        </div>";
                            } else {
                              echo "<div class='alert-box' style='background-color: purple; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']}";
                              echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales ({$memberRows['financer_name']})</span>
                                        <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span> | " .
                                $d4 .
                                " Months Old
                                        </div>";
                            }

                            echo "<table class='large-12 columns'>";
                            echo "<thead>
                                    <tr>
                                    <td>Product</td>
                                    <td>Price</td>
                                    <td>Max. Discount</td>
                                    <td>Spec. Discount</td>
                                    <td>Min. Advance</td>
                                    <td>Deal Amount</td>
                                    <td>Duration</td>
                                    <td>Deal Balance</td>
                                    <td>Monthly Pay</td>
                                    <td>Booked Date</td>
                                    <td>Start Date</td>
                                    <td>Due Date:</td>
                                    <td>Status:</td>
                                    <td>Pay</td>
                                    </tr>
                                    </thead>";

                            echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                            echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                            echo "<td style='text-align:right;'>" . number_format($installmentRows['first_payment'], 2) . '</td>';

                            $subTotal = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $installmentRows['first_payment']);
                            $installmentCharge = 0;
                            if ($memberRows['financial_charge'] == 'yes') {
                              $installmentCharge = $subTotal * 0.025;
                            }

                            $totalInstallmentCharge = $installmentCharge * $installmentRows['duration'];
                            $monthlyInstallment = $installmentRows['duration'] * $installmentCharge;
                            $finalPrice = $totalInstallmentCharge + $subTotal;

                            echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['duration'], 0) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['balance'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['monthly_payment'], 2) . '</td>';

                            echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                            echo '<td>' . date('Y-m-d H:i:s', strtotime($installmentRows['date'])) . '</td>';
                            echo "<td id='next_due_date:" . $installmentRows['id'] . "'>" . $installmentRows['next_due_date'] . '</td>';

                            if ($memberRows['status'] == 'sold') {
                              echo "<td><span class='radius success label'>SOLD</span></td>";
                            } elseif ($memberRows['status'] == 'agreement_signed') {
                              echo "<td><span class='radius success label'>SIGNED</span></td>";
                            } elseif ($memberRows['status'] == 'approved') {
                              echo "<td><span class='radius success label'>APPROVED</span></td>";
                            } elseif ($memberRows['status'] == 'booked') {
                              echo "<td><span class='radius warning label'>BOOKED</span></td>";
                            } elseif ($memberRows['status'] == 'pending') {
                              echo "<td><span class='radius alert label'>PENDING</span></td>";
                            } elseif ($memberRows['status'] == 'refunded') {
                              echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                            } elseif ($memberRows['status'] == 'expired') {
                              echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                            } else {
                              echo "<td class='right'></td>";
                            }

                            if ($installmentRows['balance'] > 0) {
                              echo '<td>';
                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_installment/' .
                                  $_GET['id'] .
                                  '/' .
                                  $installmentRows['id'] .
                                  "' class='label radius alert'>Pay</a>
                                            <a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_installment/' .
                                  $_GET['id'] .
                                  '/' .
                                  $installmentRows['id'] .
                                  "' class='label radius alert'>Pay</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            } else {
                              echo '<td>';

                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            }
                            echo '</tr>';
                            echo '</table>';
                          }
                        } else {
                          echo "<div class='alert-box' style='background-color: purple; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']}";
                          echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales ({$memberRows['financer_name']})</span>
                                <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                          echo "<table class='large-12 columns'>";
                          echo "<thead>
                                <tr>
                                <td>Product</td>
                                <td>Price</td>
                                <td>Max. Discount</td>
                                <td>Spec. Discount</td>
                                <td>Min. Advance</td>
                                <td>Deal Amount</td>
                                <td>Duration</td>
                                <td>Monthly Pay</td>
                                <td>Deal Balance</td>
                                <td>Adavance Bal.</td>
                                <td>Booked Date:</td>
                                <td>Expire Date:</td>
                                <td>Status:</td>
                                <td>Pay</td>
                                </tr>
                                </thead>";
                          echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                          echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                          $paySumQuery = "SELECT sum(amount) as amount FROM payments
                                WHERE (type='first' OR type='bookingfee' OR type='additionaladvance') AND user=:member_id
                                LIMIT 1";
                          $paySumSql = $db->prepare($paySumQuery);
                          $paySumSql->execute([':member_id' => $_GET['id']]);
                          $paidTotal = (float) $paySumSql->fetch(PDO::FETCH_OBJ)->amount;
                          echo "<td style='text-align:right;'>" . number_format($paidTotal, 2) . '</td>';

                          $subTotal = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']) - $paidTotal;

                          $installmentCharge = 0;
                          if ($memberRows['financial_charge'] == 'yes') {
                            $installmentCharge = $subTotal * 0.025;
                          }

                          $totalInstallmentCharge = $installmentCharge * $memberRows['installment_duration'];
                          $monthlyInstallment = $memberRows['installment_duration'] * $installmentCharge;
                          $finalPrice = $totalInstallmentCharge + $subTotal;
                          $monthlyPaymentFinal = $finalPrice / $memberRows['installment_duration'];

                          echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['installment_duration'], 0) . '</td>';

                          echo "<td style='text-align:right;'>" . number_format($monthlyPaymentFinal, 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';

                          $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                          $payQuery = "SELECT sum(amount) as paidAmount
                                FROM payments
                                WHERE user=:member_id and (type = 'first' || type = 'bookingfee' || type = 'additionaladvance')
                                LIMIT 1";
                          $paySql = $db->prepare($payQuery);
                          $paySql->execute([':member_id' => $memberRows['id']]);
                          $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                          $paid = (float) $payRows['paidAmount'];

                          $balance = $price - $paid;
                          echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                          echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                          echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                          if ($memberRows['status'] == 'sold') {
                            echo "<td><span class='radius success label'>SOLD</span></td>";
                          } elseif ($memberRows['status'] == 'agreement_signed') {
                            echo "<td><span class='radius success label'>SIGNED</span></td>";
                          } elseif ($memberRows['status'] == 'approved') {
                            echo "<td><span class='radius success label'>APPROVED</span></td>";
                          } elseif ($memberRows['status'] == 'booked') {
                            echo "<td><span class='radius warning label'>BOOKED</span></td>";
                          } elseif ($memberRows['status'] == 'pending') {
                            echo "<td><span class='radius alert label'>PENDING</span></td>";
                          } elseif ($memberRows['status'] == 'refunded') {
                            echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                          } elseif ($memberRows['status'] == 'expired') {
                            echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                          } else {
                            echo "<td class='right'></td>";
                          }

                          if ($memberRows['status'] != 'expired') {
                            if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                              echo '<td>';
                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_booking/' .
                                  $_GET['id'] .
                                  "' class='label radius success'>Pay</a>
                                                <a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                                <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View</a>
                                                <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_booking/' .
                                  $_GET['id'] .
                                  "' class='label radius success'>Pay</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            } else {
                              echo '<td>';
                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                                <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View</a>
                                                <a  href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View</a>
                                                <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $_GET['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            }
                          } else {
                            echo "<td><a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                        <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a></td>";
                          }

                          echo '</tr>';
                          echo '</table>';
                        }
                      } elseif ($memberRows['type'] == 'exchange' && $memberRows['sale_type'] == 'fullcash') {
                        echo "<div class='alert-box' style='background-color: deeppink; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Exchange Value:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";

                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                        <a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                        <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                        <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                        <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                        <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                        <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                        <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                        <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }

                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } elseif ($memberRows['type'] == 'exchange' && $memberRows['sale_type'] == 'installment') {
                        $installmentQuery = 'SELECT * FROM installments WHERE user=:member_id';
                        $installmentSql = $db->prepare($installmentQuery);
                        $installmentSql->execute([':member_id' => $_GET['id']]);
                        $installmentCount = $installmentSql->rowCount();

                        if ($installmentCount > 0) {
                          $installmentRows = $installmentSql->fetchAll(PDO::FETCH_ASSOC);
                          foreach ($installmentRows as $installmentRows) {
                            $d1 = new DateTime($memberRows['released_date']);
                            $d2 = new DateTime();
                            $d3 = $d1->diff($d2);
                            $d4 = $d3->y * 12 + $d3->m;

                            if ($d4 > $installmentRows['duration']) {
                              echo "<div class='alert-box' style='background-color: deeppink; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']}";
                              echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                                        <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span> | " .
                                $d4 .
                                " Months (Expired)
                                        </div>";
                            } else {
                              echo "<div class='alert-box' style='background-color: deeppink; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']}";
                              echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                                        <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span> | " .
                                $d4 .
                                " Months Old
                                        </div>";
                            }

                            echo "<table class='large-12 columns'>";
                            echo "<thead>
                                    <tr>
                                    <td>Product</td>
                                    <td>Price</td>
                                    <td>Max. Discount</td>
                                    <td>Exchange Value:</td>
                                    <td>Min. Advance</td>
                                    <td>Deal Amount</td>
                                    <td>Duration</td>
                                    <td>Deal Balance</td>
                                    <td>Monthly Pay</td>
                                    <td>Booked Date</td>
                                    <td>Start Date</td>
                                    <td>Due Date:</td>
                                    <td>Status:</td>
                                    <td>Pay</td>
                                    </tr>
                                    </thead>";

                            echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                            echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                            echo "<td style='text-align:right;'>" . number_format($installmentRows['first_payment'], 2) . '</td>';

                            $subTotal = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $installmentRows['first_payment']);
                            $installmentCharge = 0;
                            if ($memberRows['financial_charge'] == 'yes') {
                              $installmentCharge = $subTotal * 0.025;
                            }

                            $totalInstallmentCharge = $installmentCharge * $installmentRows['duration'];
                            $monthlyInstallment = $installmentRows['duration'] * $installmentCharge;
                            $finalPrice = $totalInstallmentCharge + $subTotal;

                            echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['duration'], 0) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['balance'], 2) . '</td>';
                            echo "<td style='text-align:right;'>" . number_format($installmentRows['monthly_payment'], 2) . '</td>';

                            echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                            echo '<td>' . date('Y-m-d H:i:s', strtotime($installmentRows['date'])) . '</td>';
                            echo "<td id='next_due_date:" . $installmentRows['id'] . "'>" . $installmentRows['next_due_date'] . '</td>';

                            if ($memberRows['status'] == 'sold') {
                              echo "<td><span class='radius success label'>SOLD</span></td>";
                            } elseif ($memberRows['status'] == 'agreement_signed') {
                              echo "<td><span class='radius success label'>SIGNED</span></td>";
                            } elseif ($memberRows['status'] == 'approved') {
                              echo "<td><span class='radius success label'>APPROVED</span></td>";
                            } elseif ($memberRows['status'] == 'booked') {
                              echo "<td><span class='radius warning label'>BOOKED</span></td>";
                            } elseif ($memberRows['status'] == 'pending') {
                              echo "<td><span class='radius alert label'>PENDING</span></td>";
                            } elseif ($memberRows['status'] == 'refunded') {
                              echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                            } elseif ($memberRows['status'] == 'expired') {
                              echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                            } else {
                              echo "<td class='right'></td>";
                            }

                            if ($installmentRows['balance'] > 0) {
                              echo '<td>';
                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_installment/' .
                                  $_GET['id'] .
                                  '/' .
                                  $installmentRows['id'] .
                                  "' class='label radius alert'>Pay</a>
                                            <a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'pay_installment/' .
                                  $_GET['id'] .
                                  '/' .
                                  $installmentRows['id'] .
                                  "' class='label radius alert'>Pay</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            } else {
                              echo '<td>';

                              if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                                echo "<a href='" .
                                  $siteurl .
                                  'edit-customer-schema/' .
                                  $memberRows['id'] .
                                  "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              } else {
                                echo "<a href='" .
                                  $siteurl .
                                  'api.php?type=viewPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                  $siteurl .
                                  'api.php?type=viewMasterPayments&id=' .
                                  $memberRows['id'] .
                                  "' class='label radius primary payments'>View Master</a>";
                              }
                              echo '</td>';
                            }
                            echo '</tr>';
                            echo '</table>';
                          }
                        } else {
                          echo "<div class='alert-box' style='background-color: deeppink; font-size: 18px; text-transform: uppercase;'><span>{$memberRows['fullname']}";
                          echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                                <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                          echo "<table class='large-12 columns'>";
                          echo "<thead>
                                <tr>
                                <td>Product</td>
                                <td>Price</td>
                                <td>Max. Discount</td>
                                <td>Exchange Value:</td>
                                <td>Min. Advance</td>
                                <td>Deal Amount</td>
                                <td>Duration</td>
                                <td>Monthly Pay</td>
                                <td>Deal Balance</td>
                                <td>Adavance Bal.</td>
                                <td>Booked Date:</td>
                                <td>Expire Date:</td>
                                <td>Status:</td>
                                <td>Pay</td>
                                </tr>
                                </thead>";
                          echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                          echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                          $paySumQuery = "SELECT sum(amount) as amount FROM payments
                                WHERE (type='first' OR type='bookingfee' OR type='additionaladvance') AND user=:member_id
                                LIMIT 1";
                          $paySumSql = $db->prepare($paySumQuery);
                          $paySumSql->execute([':member_id' => $_GET['id']]);
                          $paidTotal = (float) $paySumSql->fetch(PDO::FETCH_OBJ)->amount;
                          echo "<td style='text-align:right;'>" . number_format($paidTotal, 2) . '</td>';

                          $subTotal = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']) - $paidTotal;

                          $installmentCharge = 0;
                          if ($memberRows['financial_charge'] == 'yes') {
                            $installmentCharge = $subTotal * 0.025;
                          }

                          $totalInstallmentCharge = $installmentCharge * $memberRows['installment_duration'];
                          $monthlyInstallment = $memberRows['installment_duration'] * $installmentCharge;
                          $finalPrice = $totalInstallmentCharge + $subTotal;
                          $monthlyPaymentFinal = $finalPrice / $memberRows['installment_duration'];

                          echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($memberRows['installment_duration'], 0) . '</td>';

                          echo "<td style='text-align:right;'>" . number_format($monthlyPaymentFinal, 2) . '</td>';
                          echo "<td style='text-align:right;'>" . number_format($finalPrice, 2) . '</td>';

                          $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                          $payQuery = "SELECT sum(amount) as paidAmount
                                FROM payments
                                WHERE user=:member_id and (type = 'first' || type = 'bookingfee' || type = 'additionaladvance')
                                LIMIT 1";
                          $paySql = $db->prepare($payQuery);
                          $paySql->execute([':member_id' => $memberRows['id']]);
                          $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                          $paid = (float) $payRows['paidAmount'];

                          $balance = $price - $paid;
                          echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                          echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                          echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                          if ($memberRows['status'] == 'sold') {
                            echo "<td><span class='radius success label'>SOLD</span></td>";
                          } elseif ($memberRows['status'] == 'agreement_signed') {
                            echo "<td><span class='radius success label'>SIGNED</span></td>";
                          } elseif ($memberRows['status'] == 'approved') {
                            echo "<td><span class='radius success label'>APPROVED</span></td>";
                          } elseif ($memberRows['status'] == 'booked') {
                            echo "<td><span class='radius warning label'>BOOKED</span></td>";
                          } elseif ($memberRows['status'] == 'pending') {
                            echo "<td><span class='radius alert label'>PENDING</span></td>";
                          } elseif ($memberRows['status'] == 'refunded') {
                            echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                          } elseif ($memberRows['status'] == 'expired') {
                            echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                          } else {
                            echo "<td class='right'></td>";
                          }

                          if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                            echo '<td>';
                            if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                              echo "<a href='" .
                                $siteurl .
                                'pay_booking/' .
                                $_GET['id'] .
                                "' class='label radius success'>Pay</a>
                                            <a href='" .
                                $siteurl .
                                'edit-customer-schema/' .
                                $memberRows['id'] .
                                "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            } else {
                              echo "<a href='" .
                                $siteurl .
                                'pay_booking/' .
                                $_GET['id'] .
                                "' class='label radius success'>Pay</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                        <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            }
                            echo '</td>';
                          } else {
                            echo '<td>';
                            if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                              echo "<a href='" .
                                $siteurl .
                                'edit-customer-schema/' .
                                $memberRows['id'] .
                                "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                            <a  href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            } else {
                              echo "<a href='" .
                                $siteurl .
                                'api.php?type=viewPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View</a>
                                            <a href='" .
                                $siteurl .
                                'api.php?type=viewMasterPayments&id=' .
                                $_GET['id'] .
                                "' class='label radius primary payments'>View Master</a>";
                            }
                            echo '</td>';
                          }
                          echo '</tr>';
                          echo '</table>';
                        }
                      } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'promotion') {
                        echo "<div class='alert-box' style='background-color: navy; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'giveaway') {
                        echo "<div class='alert-box' style='background-color: navy; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'sponsorship') {
                        echo "<div class='alert-box' style='background-color: navy; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } elseif ($memberRows['type'] == 'foc' && $memberRows['sale_type'] == 'donation') {
                        echo "<div class='alert-box' style='background-color: navy; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of {$memberRows['type']} {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } elseif ($memberRows['type'] == 'tr' && $memberRows['sale_type'] == 'staff') {
                        echo "<div class='alert-box' style='background-color: tomato; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of Temporary Release {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      } else {
                        echo "<div class='alert-box' style='background-color: tomato; font-size: 18px; text-transform: uppercase;'>{$memberRows['fullname']}";
                        echo " - Details of Temporary Release {$memberRows['sale_type']} Sales </span>
                            <span style='float: right;'>DISPATCH - {$memberRows['dispatched']} | RELEASED - {$memberRows['released']} | STATUS - {$memberRows['status']}</span></div>";

                        echo "<table class='large-12 columns'>
                            <thead>
                            <tr>
                            <td>Product:</td>
                            <td>Cycle Price:</td>
                            <td>Max Discount:</td>
                            <td>Special Discount:</td>
                            <td>Total:</td>
                            <td>Taken By:</td>
                            <td>Balance:</td>
                            <td>Booking Date:</td>
                            <td>Expire Date:</td>
                            <td>Status:</td>
                            <td style='text-align:right;'>Actions:</td>
                            </tr></thead>";

                        echo '<tr>';
                        echo "<td><a class='payments' href='" . $siteurl . 'api.php?type=viewProduct&id=' . $memberRows['product_id'] . "'>" . $memberRows['model'] . "</a> ({$memberRows['engine_no']} - {$memberRows['frame_no']})</td>";
                        echo "<td style='text-align:right;'>" . number_format($memberRows['sale_price'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['max_discount'], 2) . '</td>';
                        echo "<td style='text-align:right;'>" . number_format($memberRows['special_discount'], 2) . '</td>';

                        $amount = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount'] + (float) $memberRows['booking_fee']);

                        echo "<td style='text-align:right;'>" . number_format($amount, 2) . '</td>';
                        echo "<td style='color:orange;'>" . $memberRows['staffname'] . '</td>';

                        $price = (float) $memberRows['sale_price'] - ((float) $memberRows['max_discount']);
                        $payQuery = "SELECT sum(amount) as paidAmount
                            FROM payments
                            WHERE user=:member_id and type IN ('first', 'cash', 'bookingfee', 'additionaladvance')
                            LIMIT 1";

                        $paySql = $db->prepare($payQuery);
                        $paySql->execute([':member_id' => $memberRows['id']]);
                        $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                        $paid = (float) $payRows['paidAmount'];
                        $balance = $price - $paid;

                        echo "<td style='text-align:right;'>" . number_format($balance, 2) . '</td>';

                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . '</td>';
                        echo '<td>' . date('Y-m-d H:i:s', strtotime($memberRows['booking_expire_date'])) . '</td>';

                        if ($memberRows['status'] == 'sold') {
                          echo "<td><span class='radius success label'>SOLD</span></td>";
                        } elseif ($memberRows['status'] == 'agreement_signed') {
                          echo "<td><span class='radius success label'>SIGNED</span></td>";
                        } elseif ($memberRows['status'] == 'approved') {
                          echo "<td><span class='radius success label'>APPROVED</span></td>";
                        } elseif ($memberRows['status'] == 'booked') {
                          echo "<td><span class='radius warning label'>BOOKED</span></td>";
                        } elseif ($memberRows['status'] == 'pending') {
                          echo "<td><span class='radius alert label'>PENDING</span></td>";
                        } elseif ($memberRows['status'] == 'refunded') {
                          echo "<td><span class='radius alert label'>REFUNDED</span></td>";
                        } elseif ($memberRows['status'] == 'expired') {
                          echo "<td><span class='radius alert label'>EXPIRED</span></td>";
                        } else {
                          echo "<td class='right'></td>";
                        }

                        echo "<td style='text-align:right;'>";
                        if ($memberRows['status'] != 'sold' && $memberRows['released'] == 'no') {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'pay_booking/' .
                              $_GET['id'] .
                              "' class='label radius success'>Pay</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        } else {
                          if (preg_match('/root/', $_SESSION['user_level']) || preg_match('/recovery/', $_SESSION['user_level']) || preg_match('/admin/', $_SESSION['user_level']) || preg_match('/supervisor/', $_SESSION['user_level'])) {
                            echo "<a href='" .
                              $siteurl .
                              'edit-customer-schema/' .
                              $memberRows['id'] .
                              "' class='radius label' style='color:white; background-color: orange;'>Edit</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a  href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          } else {
                            echo "<a href='" .
                              $siteurl .
                              'api.php?type=viewPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View</a>
                                    <a href='" .
                              $siteurl .
                              'api.php?type=viewMasterPayments&id=' .
                              $_GET['id'] .
                              "' class='label radius primary payments'>View Master</a>";
                          }
                        }
                        echo '</td>';
                        echo '</tr>';
                        echo '</table>';
                      }
                    } ?>
                </div>
                <?php if (!empty($memberRows['member_product_id'])) { ?>
                    <div class='large-12 columns'>

                        <div class='alert-box' style='text-transform: uppercase; background-color: lightgrey; border: 1px dashed black; color: black;'>ADDITIONAL INFO

                            <span>
                                <?php
                                echo " | <span style='font-weight:bold;'>COLLECTION POINT : " . $memberRows['collection_point'] . '</span>';

                                if ($memberRows['sale_type'] == 'installment' && $memberRows['financial_charge'] == 'no') {
                                  echo " | <span style='font-weight:bold; color:red;'>NO FINANCIAL CHARGES</span>";
                                }

                                if ($memberRows['conditions'] == 'used') {
                                  echo " | <span style='font-weight:bold; color:red;'>USED RESALE</span>";
                                }
                                ?>
                            </span>


                            <span style='float: right;'>
                                <?php
                                $proLocQuery = 'SELECT loc.name, pro.remarks FROM products as pro JOIN locations as loc on pro.agent_id = loc.id WHERE pro.id=:product_id';
                                $proLocSql = $db->prepare($proLocQuery);
                                $proLocSql->execute([':product_id' => $memberRows['product_id']]);
                                $proLocRows = $proLocSql->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($proLocRows as $proLocRows) {
                                  if (empty($proLocRows['name'])) {
                                    echo 'Location : ' . $proLocRows['name'];
                                  }
                                }
                                if (empty($memberRows['remarks'])) {
                                  echo ' | Remark : ' . $memberRows['remarks'];
                                }
                                ?>
                            </span>
                        </div>
                        <div class="card-container">

                            <div class="card">
                                <?php
                                echo "<h5 style='text-align:center'>REGISTRATION<br>";
                                $regQuery = 'SELECT * FROM registrations WHERE product_id=:product_id LIMIT 1';
                                $regSql = $db->prepare($regQuery);
                                $regSql->execute([':product_id' => $memberRows['product_id']]);
                                $regCount = $regSql->rowCount();

                                if ($regCount > 0) {
                                  $regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);
                                  foreach ($regRows as $regRows) {
                                    if ($regRows['status'] == 'submitted') {
                                      echo "<span class='radius success label' style='font-size: 15px;'>Submitted</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Submitted on " . $regRows['submitted_date'] . ' | Ref. # ' . $regRows['reference'] . '</p>';
                                    } elseif ($regRows['status'] == 'paid') {
                                      echo "<span class='radius success label' style='font-size: 15px;'>Paid</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Paid on " . $regRows['paid_date'] . ' | Ref. # ' . $regRows['reference'] . '</p>';
                                    } elseif ($regRows['status'] == 'collected') {
                                      echo "<span class='radius success label' style='font-size: 15px;'>" .
                                        $regRows['registration_number'] .
                                        "</span>
                                            </h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Collected on " . $regRows['collected_date'] . ' | Ref. # ' . $regRows['reference'] . '</p>';
                                    } else {
                                      echo "<span class='radius alert label' style='font-size: 15px;'>Pending</span></h5>";
                                    }
                                  }
                                } else {
                                  if (empty($memberRows['registration_number'])) {
                                    echo "<span class='radius alert label' style='font-size: 15px;'>Pending</span></h5>";
                                  } else {
                                    echo "<span class='radius success label' style='font-size: 15px;'>" . $memberRows['registration_number'] . '</span></h5>';
                                  }
                                }
                                ?>
                            </div>
                            <div class="card">
                                <?php
                                $roadworthinessQuery = 'SELECT * FROM roadworthiness WHERE product_id=:product_id LIMIT 1';
                                $roadworthinessSql = $db->prepare($roadworthinessQuery);
                                $roadworthinessSql->execute([':product_id' => $memberRows['product_id']]);
                                $roadworthinessCount = $roadworthinessSql->rowCount();
                                echo "<h5 style='text-align:center'>ROADWORTHINESS";

                                if ($roadworthinessCount > 0) {
                                  $roadworthinessRows = $roadworthinessSql->fetchAll(PDO::FETCH_ASSOC);
                                  foreach ($roadworthinessRows as $roadworthinessRows) {
                                    echo "<a style='float: right;' title='Edit Roadworthiness' href='" . $siteurl . 'edit-roadworthiness/' . $roadworthinessRows['roadworthiness_id'] . "'><i class='fa fa-pencil-square' aria-hidden='true'></i></a>";

                                    if ($roadworthinessRows['sticker_status'] == 'active') {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Active</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $roadworthinessRows['from_date'] . ' | Valid To ' . $roadworthinessRows['to_date'] . '</p>';
                                    } elseif ($roadworthinessRows['sticker_status'] == 'expired') {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Expired</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $roadworthinessRows['from_date'] . ' | Valid To ' . $roadworthinessRows['to_date'] . '</p>';
                                    } else {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Deactivated</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $roadworthinessRows['from_date'] . ' | Valid To ' . $roadworthinessRows['to_date'] . '</p>';
                                    }
                                  }
                                } else {
                                  echo "<a style='float: right;' title='Add Roadworthiness' href='" .
                                    $siteurl .
                                    'add-roadworthiness-direct/' .
                                    $memberRows['product_id'] .
                                    "'><i class='fa fa-plus-square' aria-hidden='true'></i></a><br>
                                    <span class='radius alert label' style='font-size: 15px;'>Pending</span></h5>";
                                }
                                ?>
                            </div>
                            <div class="card">
                                <?php
                                $annualFeeQuery = 'SELECT * FROM annual_fee WHERE product_id=:product_id LIMIT 1';
                                $annualFeeSql = $db->prepare($annualFeeQuery);
                                $annualFeeSql->execute([':product_id' => $memberRows['product_id']]);
                                $annualFeeCount = $annualFeeSql->rowCount();
                                echo "<h5 style='text-align:center'>ANNUAL FEE";

                                if ($annualFeeCount > 0) {
                                  $annualFeeRows = $annualFeeSql->fetchAll(PDO::FETCH_ASSOC);
                                  foreach ($annualFeeRows as $annualFeeRows) {
                                    echo "<a style='float: right;' title='Edit Annual-Fee' href='" . $siteurl . 'edit-annualfee/' . $annualFeeRows['annualfee_id'] . "'><i class='fa fa-pencil-square' aria-hidden='true'></i></a>";

                                    if ($annualFeeRows['sticker_status'] == 'active') {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Active</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $annualFeeRows['from_date'] . ' | Valid To ' . $annualFeeRows['to_date'] . '</p>';
                                    } elseif ($annualFeeRows['sticker_status'] == 'expired') {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Expired</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $annualFeeRows['from_date'] . ' | Valid To ' . $annualFeeRows['to_date'] . '</p>';
                                    } else {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Deactivated</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $annualFeeRows['from_date'] . ' | Valid To ' . $annualFeeRows['to_date'] . '</p>';
                                    }
                                  }
                                } else {
                                  echo "<a style='float: right;' title='Add Annual-Fee' href='" .
                                    $siteurl .
                                    'add-annualfee-direct/' .
                                    $memberRows['product_id'] .
                                    "'><i class='fa fa-plus-square' aria-hidden='true'></i></a><br>
                                    <span class='radius alert label' style='font-size: 15px;'>Pending</span></h5>";
                                }
                                ?>
                            </div>
                            <div class="card">
                                <?php
                                $insuranceQuery = 'SELECT * FROM insurance WHERE product_id=:product_id LIMIT 1';
                                $insuranceSql = $db->prepare($insuranceQuery);
                                $insuranceSql->execute([':product_id' => $memberRows['product_id']]);
                                $insuranceCount = $insuranceSql->rowCount();
                                echo "<h5 style='text-align:center'>INSURANCE";

                                if ($insuranceCount > 0) {
                                  $insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);

                                  foreach ($insuranceRows as $insuranceRows) {
                                    echo "<a style='float: right;' title='Edit Insurance' href='" . $siteurl . 'edit-insurance/' . $insuranceRows['insurance_id'] . "'><i class='fa fa-pencil-square' aria-hidden='true'></i></a>";

                                    if ($insuranceRows['sticker_status'] == 'active') {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Active</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $insuranceRows['from_date'] . ' | Valid To ' . $insuranceRows['to_date'] . '</p>';
                                    } elseif ($insuranceRows['sticker_status'] == 'expired') {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Expired</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $insuranceRows['from_date'] . ' | Valid To ' . $insuranceRows['to_date'] . '</p>';
                                    } else {
                                      echo "<br><span class='radius success label' style='font-size: 15px;'>Deactivated</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Valid From " . $insuranceRows['from_date'] . ' | Valid To ' . $insuranceRows['to_date'] . '</p>';
                                    }
                                  }
                                } else {
                                  echo "<a style='float: right;' title='Add Insurance' href='" .
                                    $siteurl .
                                    'add-insurance-direct/' .
                                    $memberRows['product_id'] .
                                    "'><i class='fa fa-plus-square' aria-hidden='true'></i></a><br>
                                    <span class='radius alert label' style='font-size: 15px;'>Pending</span></h5>";
                                }
                                ?>
                            </div>
                            <div class="card">
                                <?php
                                $vioationQuery = 'SELECT * FROM violation WHERE product_id=:product_id';
                                $vioationSql = $db->prepare($vioationQuery);
                                $vioationSql->execute([':product_id' => $memberRows['product_id']]);
                                $vioationCount = $vioationSql->rowCount();
                                echo "<h5 style='text-align:center'>VIOLATIONS";

                                if ($vioationCount > 0) {
                                  echo "<br><a href='" . $siteurl . 'api.php?type=viewViolations&id=' . $memberRows['product_id'] . "' class='radius blue label payments' style='font-size: 15px;'>" . $vioationCount . ' Violations</a>';
                                } else {
                                  echo "<a style='float: right;' title='Add Violation' href='" .
                                    $siteurl .
                                    'add-violation-direct/' .
                                    $memberRows['product_id'] .
                                    "'><i class='fa fa-plus-square' aria-hidden='true'></i></a><br>
                                    <span class='radius alert label' style='font-size: 15px;'>No Violation</span></h5>";
                                }
                                ?>
                            </div>
                            <div class="card">
                                <h5 style='text-align:center'>DISPATCH<br>
                                    <?php if ($memberRows['released'] == 'yes') {
                                      echo "<span class='radius success label' style='font-size: 15px;'>RELEASED</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Released By " .
                                        $memberRows['rel_staff'] .
                                        ' on ' .
                                        date('Y-m-d', strtotime($memberRows['released_date'])) .
                                        '<br>Dispatched By ' .
                                        $memberRows['dis_staff'] .
                                        ' on ' .
                                        date('Y-m-d', strtotime($memberRows['dispatched_date'])) .
                                        '<br></p>';
                                    } elseif ($memberRows['dispatched'] == 'yes') {
                                      echo "<span class='radius success label' style='font-size: 15px;'>DISPATCHED</span></h5>";
                                      echo "<p style='text-align:center; font-size: xx-small;'>Dispatched By " . $memberRows['dis_staff'] . ' on ' . date('Y-m-d', strtotime($memberRows['dispatched_date'])) . '<br></p>';
                                    } else {
                                      echo "<span class='radius alert label' style='font-size: 15px;'>Pending</span></h5>";
                                    } ?>
                            </div>
                        </div>
                        <br>
                    </div>
                <?php } ?>
                <div class='large-12 columns'>
                    <div class='alert-box' style='text-transform: uppercase; background-color: lightgrey; border: 1px dashed black; color: black;'>REMARKS
                        <span style='float: right;'>
                            <?php echo "<a href='" . $siteurl . 'api.php?type=add-remarks-view&id=' . $_GET['id'] . "' class='payments' style='color: white; text-decoration: underline; font-weight: bold;'>Add Remakrs</a>"; ?>
                        </span>
                    </div>

                    <table id="remarksTable" class="display nowrap" style="width:100%;">
                        <thead>
                            <tr>
                                <td>Date</td>
                                <td>Department</td>
                                <td>Added By</td>
                                <td>Remark</td>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $remarkQuery = "SELECT DISTINCT rem.*, staff.level
                            FROM remarks as rem
                            LEFT JOIN sales_staff as staff on rem.created_by = staff.fullname
                            WHERE rem.member_id=:member_id
                            ORDER BY rem.created_date DESC";

                            $remarkSql = $db->prepare($remarkQuery);
                            $remarkSql->execute([':member_id' => $_GET['id']]);
                            $remarkRows = $remarkSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($remarkRows as $remarkRows) {
                              if ($remarkRows['level'] == 'root') {
                                echo '<tr>';
                                echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
                                echo "<td style='color: red; font-weight:bold;'>Management</td>";
                                echo '<td>' . $remarkRows['created_by'] . '</td>';
                                echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $remarkRows['remarks'] . '</td>';
                                echo '</tr>';
                              } elseif ($remarkRows['level'] == 'admin') {
                                echo '<tr>';
                                echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
                                echo "<td style='color: blue; font-weight:bold;'>Admin Dep.</td>";
                                echo '<td>' . $remarkRows['created_by'] . '</td>';
                                echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $remarkRows['remarks'] . '</td>';
                                echo '</tr>';
                              } elseif ($remarkRows['level'] == 'supervisor' || $remarkRows['level'] == 'sales') {
                                echo '<tr>';
                                echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
                                echo "<td style='color: green; font-weight:bold;'>Sales Dep.</td>";
                                echo '<td>' . $remarkRows['created_by'] . '</td>';
                                echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $remarkRows['remarks'] . '</td>';
                                echo '</tr>';
                              } elseif ($remarkRows['level'] == 'recovery') {
                                echo '<tr>';
                                echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
                                echo "<td style='color: purple; font-weight:bold;'>Recovery Dep.</td>";
                                echo '<td>' . $remarkRows['created_by'] . '</td>';
                                echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $remarkRows['remarks'] . '</td>';
                                echo '</tr>';
                              } elseif ($remarkRows['level'] == 'finance') {
                                echo '<tr>';
                                echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
                                echo "<td style='color: red; font-weight:bold;'>Finance Dep.</td>";
                                echo '<td>' . $remarkRows['created_by'] . '</td>';
                                echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $remarkRows['remarks'] . '</td>';
                                echo '</tr>';
                              } elseif ($remarkRows['level'] == 'service') {
                                echo '<tr>';
                                echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
                                echo "<td style='color: orange; font-weight:bold;'>Service Center Dep.</td>";
                                echo '<td>' . $remarkRows['created_by'] . '</td>';
                                echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $remarkRows['remarks'] . '</td>';
                                echo '</tr>';
                              } else {
                                echo '<tr>';
                                echo '<td>' . date('Y-m-d H:i:s', strtotime($remarkRows['created_date'])) . '</td>';
                                echo "<td style='color: orange; font-weight:bold;'>SYSTEM</td>";
                                echo '<td>' . $remarkRows['created_by'] . '</td>';
                                echo "<td style='word-break: break-word; vertical-align: top; white-space: normal !important;'>" . $remarkRows['remarks'] . '</td>';
                                echo '</tr>';
                              }
                            }
                            ?>
                        </tbody>
                    </table>
                    <br>
                </div>
    <?php }
      }
    } catch (PDOException $e) {
      echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
    }
    ?>

    <script src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
    <script src="<?php echo $siteurl; ?>javascripts/search.js"></script>
    <script src="<?php echo $siteurl; ?>javascripts/table.js"></script>
    <script src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
    <link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />


    <script type="text/javascript">
        $(document).ready(function() {
            $('#remarksTable').DataTable({
                lengthChange: false,
                responsive: true,
                info: false,
                searching: false,
                scrollX: false,
                ordering: false,
                lengthMenu: [
                    [-1]
                ],

            });
        });

        $("a.payments").colorbox({
            onComplete: function() {}
        });
    </script>
</body>

</html>
