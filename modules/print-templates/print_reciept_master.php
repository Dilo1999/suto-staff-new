<?php
if (!defined('direct')) {
  die('Sorry');
} ?>
<link rel="stylesheet" href="../../staff/stylesheets/normalize.css" />
<link rel="stylesheet" href="../../staff/stylesheets/app.css" />
<style>
    p {
        font-size: 11px;
        line-height: 1px;
        font-weight: bold;
    }

    @media print {
        .noPrint {
            display: none;
        }

    }
</style>
<?php if (isset($_GET['id'])) {
  $payQuery = "SELECT pay.*,
    mem.id as member_id, mem.booked_date, mem.id_no, mem.fullname, mem.contact_no, mem.address, mem.sale_price as mem_sale_price, mem.max_discount as mem_max_discount, mem.special_discount as mem_special_discount, mem.min_advance as mem_min_advance, mem.booking_fee, mem.booking_expire_date, mem.type as memberType, mem.installment_duration, mem.financial_charge,
    pro.name as model, pro.engine_no, pro.frame_no, pro.color, pro.registration_number,
    loc.title as locationName, loc.address as locationAddress, loc.contact as locationContact, loc.email as locationEmail,
    inst.balance as total_balance, inst.next_due_date,
    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id
    FROM payment_master as pay
    LEFT JOIN members as mem on pay.user = mem.id
    LEFT JOIN member_products as mempro on mem.id = mempro.member_id
    LEFT JOIN products as pro on mempro.product_id = pro.id
    LEFT JOIN models as modl on mem.model_id = modl.model_id
    LEFT JOIN installments as inst on pay.installment_id = inst.id
    LEFT JOIN locations as loc on pay.agent_id = loc.id
    WHERE pay.id=:payment_id";

  $paySql = $db->prepare($payQuery);
  $paySql->execute([':payment_id' => $_GET['id']]);
  $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);
  foreach ($payRows as $payRows) { ?>

        <div class="large-12 columns">

            <div class="large-12 columns">
                <div style="float: left; padding-top: 15px;">
                    <span style="font-size: 20px; font-weight: bolder;">LITUS AUTOMOBILES</span><br>
                    <span style="font-size: 10px;"><?php echo $payRows['locationName']; ?> | <?php echo $payRows['locationAddress']; ?></span><br>
                    <span style="font-size: 10px;"><?php echo $payRows['locationContact']; ?> | <?php echo $payRows['locationEmail']; ?></span>
                </div>

                <div style="float: right">
                    <img src="../images/LA.png" width="150">
                </div>
            </div>

            <div class="large-12 columns" style="margin: 10px; text-align: center; border-top:1px solid black; border-bottom:1px solid black;">
                <span style="font-size: 24px; font-weight: bolder;">RECEIPT</span>
            </div>

            <div class="large-12 columns">
                <br>
                <table style="width:100%; border:0px;">
                    <tr>
                        <!-- CUSTOMER INFO -->
                        <td>
                            <p style="font-weight: bolder;">CUSTOMER INFO</p>
                            <p>Name: <?php echo $payRows['fullname']; ?></p>
                            <p>ID Card #: <?php echo $payRows['id_no']; ?></p>
                            <p>Contact #: <?php echo $payRows['contact_no']; ?></p>
                            <p>Address: <?php echo $payRows['address']; ?></p>
                        </td>

                        <!-- CYCLE INFO -->
                        <?php if (empty($payRows['member_product_id'])) { ?>
                            <td>
                                <p style="font-weight: bolder;">CYCLE INFO</p>
                                <p>Model: <?php echo $payRows['model_name']; ?></p>
                                <p>Year: <?php echo $payRows['model_year']; ?></p>
                                <p>Color: <?php echo $payRows['model_color']; ?></p>
                                <p></p>
                            </td>
                        <?php } else { ?>
                            <td>
                                <p style="font-weight: bolder;">CYCLE INFO</p>
                                <p>Model: <?php echo $payRows['model']; ?></p>
                                <p>Engine #: <?php echo $payRows['engine_no']; ?></p>
                                <p>Frame #: <?php echo $payRows['frame_no']; ?></p>
                                <p>Color: <?php echo $payRows['color']; ?></p>
                            </td>
                        <?php } ?>
                        <!-- PAYMENT INFO -->
                        <td>
                            <p style="font-weight: bolder;">PAYMENT INFO</p>
                            <p>Date: <?php echo date('d M, Y', strtotime($payRows['payment_date'])); ?></p>
                            <p>Receipt #: R-<?php echo $payRows['id']; ?></p>
                            <p>Showroom: <?php echo $payRows['locationName']; ?></p>
                            <p>Cycle No: <?php echo $payRows['registration_number']; ?></p>
                        </td>
                    </tr>
                    <tr style='border: 1px solid black; width:70%; font-weight: bolder;'>
                        <!-- SALE INFO -->
                        <td>
                            <p style="font-weight: bolder;">SALE INFO</p>
                            <p>Date: <?php echo date('d M, Y', strtotime($payRows['booked_date'])); ?></p>
                            <p>Sale Price : <?php echo number_format($payRows['mem_sale_price'], 2); ?></p>
                            <p>Discount: <?php echo number_format($payRows['mem_max_discount'], 2); ?></p>
                            <p>Cycle Price:
                                <?php
                                $cyclePrice = $payRows['mem_sale_price'] - $payRows['mem_max_discount'];
                                echo number_format($cyclePrice, 2);
                                ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <?php
            echo "<div class='large-12 columns'>
            <table class='large-12 columns' style='border: 1px solid black;'>
            <thead>
            <tr>
            <td>Details:</td>
            <td>Amount:</td>
            </tr>
            </thead>";

            $masterAmount = 0;
            $master_MaxDiscount = 0;
            $master_SpecialDiscount = 0;
            $masterTotal = 0;

            $payDetailQuery = 'SELECT * FROM payments WHERE payment_master_id=:payment_master_id ORDER BY payment_date';
            $payDetailSql = $db->prepare($payDetailQuery);
            $payDetailSql->execute([':payment_master_id' => $payRows['id']]);
            $payDetailRows = $payDetailSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($payDetailRows as $payDetailRows) {
              $masterAmount += (float) $payDetailRows['amount'];
              $master_MaxDiscount += (float) $payDetailRows['max_discount'];
              $masterTotal = $masterAmount - $master_MaxDiscount;
              $masterType = $payDetailRows['type'];

              if ($masterType == 'first') {
                echo "<tr style='border: 1px solid black; width:70%; font-weight: bolder;'>
                    <td>Advance Payment</td>
                    <td style='text-align: right; width:30%;'>MVR " .
                  number_format($payDetailRows['amount'], 2) .
                  "</td>
                    </tr>";

                $result = calculateInstallment($payRows['member_id'], $payDetailRows['payment_date']);

                echo "<tr>
                    <td></td>
                    <td></td>
                    </tr>";

                echo "<tr style='border: 1px dash black; font-weight: bolder;'>
                    <td>Deal Balance</td>
                    <td style='text-align: right; width:30%;'>MVR  " .
                  number_format($result['finalPrice'], 2) .
                  "</td>
                    </tr>";
              } elseif ($masterType == 'additionaladvance') {
                echo "<tr style='border: 1px solid black; width:70%; font-weight: bolder;'>
                    <td>Additional Advance Payment</td>
                    <td style='text-align: right; width:30%;'>MVR " .
                  number_format($payDetailRows['amount'], 2) .
                  "</td>
                    </tr>";

                $result = calculateInstallment($payRows['member_id'], $payDetailRows['payment_date']);

                echo "<tr>
                    <td></td>
                    <td></td>
                    </tr>";

                echo "<tr style='border: 1px dash black; font-weight: bolder;'>
                    <td>Deal Balance</td>
                    <td style='text-align: right; width:30%;'>MVR  " .
                  number_format($result['finalPrice'], 2) .
                  "</td>
                    </tr>";
              } elseif ($masterType == 'bookingfee') {
                echo "<tr style='border: 1px solid black; width:70%;'>
                    <td>Booking Payment<br>Bookings are valid only for 24 hours. After payment is made, the booking fee is non-refundable.</td>
                    <td style='text-align: right; width:30%;'>MVR " .
                  number_format($payDetailRows['amount'], 2) .
                  "</td>
                    </tr>";

                $result = calculateInstallment($payRows['member_id'], $payDetailRows['payment_date']);

                echo "<tr>
                    <td></td>
                    <td></td>
                    </tr>";

                echo "<tr style='border: 1px dash black; font-weight: bolder;'>
                    <td>Deal Balance</td>
                    <td style='text-align: right; width:30%;'>MVR  " .
                  number_format($result['finalPrice'], 2) .
                  "</td>
                    </tr>";
              } elseif ($masterType == 'final') {
                echo "<tr style='border: 1px solid black; width:70%;'>
                    <td>Final Payment</td>
                    <td style='text-align: right; width:30%;'>MVR " .
                  number_format($payRows['amount'] + $payRows['max_discount'], 2) .
                  "</td></tr>
                  <tr style='border: 1px solid black; width:70%;'>
                    <td>Discount</td>
                    <td style='text-align: right; width:30%;'>MVR " .
                  number_format($payRows['max_discount'], 2) .
                  "</td></tr>
                  <tr style='border: 1px solid black;'>
                    <td>Total</td>
                    <td style='text-align: right; width:30%;'>MVR  " .
                  number_format($payRows['amount'], 2) .
                  "</td></tr>
                  <tr style='border: 1px solid black;'>
                    <td>Balance</td>
                    <td style='text-align: right; width:30%;'>MVR  " .
                  number_format($payRows['balance'], 2) .
                  '</td></tr>';
              } else {
                if ($masterType == 'installment') {
                  $month = date('F', strtotime($payDetailRows['payment_of']));
                  $year = date('Y', strtotime($payDetailRows['payment_of']));

                  echo "<tr style='border: 1px solid black;'><td>";
                  echo $masterType .
                    ' Payment For : ' .
                    $month .
                    ' - ' .
                    $year .
                    ' (Next Due Date: ' .
                    date('F, Y', strtotime($payRows['next_due_date'])) .
                    ")</td>
                        <td style='text-align: right; width:30%;'>MVR " .
                    number_format($payDetailRows['amount'], 2) .
                    "</td>
                        </tr>";
                } else {
                  echo "<tr style='border: 1px solid black;'><td>";
                  echo $masterType . ' Payment</td>';
                  echo "<td style='text-align: right; width:30%;'>MVR " .
                    number_format($payDetailRows['amount'], 2) .
                    "</td>
                        </tr>";
                }

                echo "<tr style='border: 1px solid black; width:70%;'>
                    <td>Discount</td>
                    <td style='text-align: right; width:30%;'>MVR " .
                  number_format($master_MaxDiscount, 2) .
                  "</td>
                    </tr>
                    <tr style='border: 1px solid black;'>
                    <td>Total</td>
                    <td style='text-align: right; width:30%;'>MVR  " .
                  number_format($masterTotal, 2) .
                  "</td>
                    </tr>
                    <tr style='border: 1px solid black;'>
                    <td>Balance</td>
                    <td style='text-align: right; width:30%;'>MVR  " .
                  number_format($payRows['balance'], 2) .
                  "</td>
                    </tr>";
              }
            }

            echo '</table>';
            ?>


            <div class="large-12 columns" style="text-align: center; bottom:0">
                <span style="font-size: 10px; text-transform: uppercase;">
                    <b>*** THANK YOU FOR YOUR BUSINESS ***</b>
                </span>
                <br>
                <span style="font-size: 8px; text-transform: uppercase; text-align-last: justify;">
                    <b>LITUS Automobiles</b> | Ma. Kurinbeege | Chandhaneee Magu | <b>Hotline:</b> 7792289 | <b>Tel:</b>
                    3003777 | www.litusautomobiles.com
                </span>
                <hr>
                <span style="font-size: 8px; text-transform: uppercase; text-align-last: justify;">
                    <b>Male Showroom :</b> +960 7792289 &nbsp; | &nbsp;
                    <b>Hulhumale Showroom :</b> +960 7662289 &nbsp; | &nbsp;
                    <b>Male Service Center :</b> +960 7792278 &nbsp; | &nbsp;
                    <b>Hithadhoo Showroom :</b> +960 7797445 &nbsp; | &nbsp;
                    <b>Feydhoo Showroom :</b> +960 7797303 &nbsp; | &nbsp;
                    <b>Fuvahmulah Showroom :</b> +960 7921730 &nbsp; | &nbsp;
                    <b>Thainadhoo Showroom :</b> +960 7786452 &nbsp; | &nbsp;
                    <b>Vilingili Showroom :</b> +960 7954923 &nbsp; | &nbsp;
                    <b>Fonadhoo Showroom :</b> +960 7795213 &nbsp; | &nbsp;
                    <b>Kudahuvadhoo Showroom :</b> +960 7923566 &nbsp; | &nbsp;
                    <b>Naifaru Showroom :</b> +960 7981008
                </span>
                <br>
                <?php
                $staffQuery = 'SELECT * FROM sales_staff WHERE id =:staff_id LIMIT 1';
                $staffSql = $db->prepare($staffQuery);
                $staffSql->execute([':staff_id' => $_SESSION['staff_id']]);
                $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($staffRows as $staffRows) {
                  echo "<span style='font-size:7px;'>Printed On : " . date('l jS \of F Y h:i:s A') . ' by ' . $staffRows['fullname'] . '</span>';
                }
                ?>
            </div>



        </div>
<?php }
}
