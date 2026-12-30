<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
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
<?php

if (isset($_GET['id'])) {

    $memQuery = "SELECT mem.*, fin.financer_name, fin.hold_days,
    loc.title as locationName, loc.address as locationAddress, loc.contact as locationContact, loc.email as locationEmail,
    pro.id as product_id, pro.name as model, pro.engine_no, pro.frame_no, pro.color, pro.registration_number,
    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id,
    staff.fullname as staffName  
    FROM members as mem        
    LEFT JOIN member_products as mempro on mem.id=mempro.member_id
    LEFT JOIN products as pro on mempro.product_id=pro.id
    LEFT JOIN locations as loc on mem.agent_id = loc.id
    LEFT JOIN financer as fin on mem.financer_id=fin.financer_id 
    LEFT JOIN sales_staff as staff on mem.registered_by = staff.id  
    LEFT JOIN models as modl on mem.model_id = modl.model_id 
    WHERE mem.id=:member_id 
    LIMIT 1";

    $memSql = $db->prepare($memQuery);
    $memSql->execute(array(':member_id' => $_GET['id']));
    $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($memRows as $memRows) {
?>

        <div class="large-12 columns">
            <div class="large-12 columns">
                <div style="float: left; padding-top: 15px;">
                    <span style="font-size: 20px; font-weight: bolder;">LITUS AUTOMOBILES</span><br>
                    <span style="font-size: 10px;"><?php echo $memRows['locationName']; ?> | <?php echo $memRows['locationAddress']; ?></span><br>
                    <span style="font-size: 10px;"><?php echo $memRows['locationContact']; ?> | <?php echo $memRows['locationEmail']; ?></span>
                </div>

                <div style="float: right">
                    <img src="../images/LA.png" width="150">
                </div>
            </div>
            <br>
            <br>
            <div class="large-12 columns" style="margin: 10px; text-align: center; border-top:1px solid black; border-bottom:1px solid black;">
                <span style="font-size: 24px; font-weight: bolder;">QUOTATION</span>
            </div>

            <div class="large-12 columns">
                <table style="width:100%; border:0px;">
                    <tr>
                        <td>
                            <p style="font-weight: bolder;">CUSTOMER INFO</p>
                            <?php
                            if ($memRows['type'] == 'corporate') {
                                echo "<p>Name: {$memRows['financer_name']}</p>
                                <p>C/O: {$memRows['fullname']}</p>";
                            } else {
                                echo "<p>Name: {$memRows['fullname']}</p>";
                            }
                            ?>
                            <p>ID Card #: <?php echo $memRows['id_no']; ?></p>
                            <p>Contact #: <?php echo $memRows['contact_no']; ?></p>
                        </td>
                        <td style="float: right;">
                            <p style="font-weight: bolder;">QUOTATION INFO</p>
                            <p>Date: <?php echo date("d M, Y", strtotime($memRows['booked_date'])); ?></p>
                            <p>Quotation #: QT-LAM-<?php echo sprintf("%06d", $memRows['id']); ?></p>
                            <p>Showroom: <?php echo $memRows['locationName']; ?></p>
                            <p>Expire Date: <?php echo date("d M, Y", strtotime($memRows['booking_expire_date'])); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class='large-12 columns'>
                <table class='large-12 columns' style='border: 1px solid black;'>
                    <thead>
                        <tr>
                            <td>Description:</td>
                            <td style="text-align: right;">Price:</td>
                            <td style="text-align: right;">GST:</td>
                            <td style="text-align: right;">Amount(Inc Tax):</td>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <?php
                            if (empty($memRows['member_product_id'])) {
                            ?>
                                <td>
                                    Model: <?php echo $memRows['model_name']; ?><br>
                                    Year: <?php echo $memRows['model_year']; ?><br>
                                    Color: <?php echo $memRows['color']; ?><br>
                                    <br>
                                </td>
                            <?php
                            } else {
                            ?>
                                <td>
                                    Product: <?php echo $memRows['model']; ?><br>
                                    Engine #: <?php echo $memRows['engine_no']; ?><br>
                                    Chassis #: <?php echo $memRows['frame_no']; ?><br>
                                    Color: <?php echo $memRows['color']; ?>
                                </td>
                            <?php
                            }

                            $taxPrice = $memRows['sale_price'];
                            $nonTaxPrice = $taxPrice / 1.08;
                            $taxAmountPrice = $taxPrice - $nonTaxPrice;

                            $max_discount = $memRows['max_discount'];
                            $nonTax_max_discount = $max_discount / 1.08;
                            $taxAmount_max_discount = $max_discount - $nonTax_max_discount;

                            $special_discount = $memRows['special_discount'];
                            $nonTax_special_discount = $special_discount / 1.08;
                            $taxAmount_special_discount = $special_discount - $nonTax_special_discount;

                            $finalPrice = $taxPrice - ($max_discount + $special_discount);
                            $nonTax_finalPrice = $nonTaxPrice - ($nonTax_max_discount + $nonTax_special_discount);
                            $taxAmount_finalPrice = $taxAmountPrice - ($taxAmount_max_discount + $taxAmount_special_discount);
                            ?>

                            <td style="text-align: right;"><?php echo number_format((float)$nonTaxPrice, 2); ?></td>
                            <td style="text-align: right;"><?php echo number_format((float)$taxAmountPrice, 2); ?></td>
                            <td style="text-align: right;"><?php echo number_format((float)$taxPrice, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Discount:</td>
                            <td style="text-align: right;"><?php echo number_format((float)$nonTax_max_discount, 2); ?></td>
                            <td style="text-align: right;"><?php echo number_format((float)$taxAmount_max_discount, 2); ?></td>
                            <td style="text-align: right;"><?php echo number_format((float)$max_discount, 2); ?></td>
                        </tr>
                        <?php
                        if($special_discount > 0)
                        {
                            ?>
                            <tr>
                                <td style="text-transform: capitalize;">Special Discount ( <?php echo "{$memRows['type']}-{$memRows['sale_type']}"; ?> ):</td>
                                <td style="text-align: right;"><?php echo number_format((float)$nonTax_special_discount, 2); ?></td>
                                <td style="text-align: right;"><?php echo number_format((float)$taxAmount_special_discount, 2); ?></td>
                                <td style="text-align: right;"><?php echo number_format((float)$special_discount, 2); ?></td>
                            </tr>
                            <?php
                        }
                        ?>
                        <tr style="border-top: 1px solid black; font-weight: bold;">
                            <td>Total:</td>
                            <td style="text-align: right;"><?php echo number_format((float)$nonTax_finalPrice, 2); ?></td>
                            <td style="text-align: right;"><?php echo number_format((float)$taxAmount_finalPrice, 2); ?></td>
                            <td style="text-align: right;"><?php echo number_format((float)$finalPrice, 2); ?></td>                           
                        </tr>
                    </tbody>
                </table>

                <span style="font-size: 10px; text-transform: uppercase;">
                    <b>Terms and conditions:</b><br>
                    ▪ The price indicated on the quotation is valid.<br>
                    ▪ Product is reserved for <b>
                        <?php
                        if ($memRows['type'] == 'corporate') {
                            echo "{$memRows['hold_days']} days";
                        } else {
                            echo "24 hours";
                        }
                        ?>.
                    </b>
                </span>
                <br>
                <br>
                <br>
                <span style="font-size: 10px; text-transform: uppercase;">
                    <b>Authorized By:</b><br>
                    Sales Officer: <b><?php echo $memRows['staffName']; ?></b><br>
                    Date: <b><?php echo date("d M, Y", strtotime($memRows['booked_date'])); ?></b><br><br>
                    Signature: .....................................................
                </span>
                <hr>
            </div>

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
                $staffQuery = "SELECT * FROM sales_staff WHERE id =:staff_id LIMIT 1";
                $staffSql = $db->prepare($staffQuery);
                $staffSql->execute(array(':staff_id' => $_SESSION['staff_id']));
                $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($staffRows as $staffRows) {
                    echo "<span style='font-size:7px;'>Printed On : " . date('l jS \of F Y h:i:s A') . " by " . $staffRows['fullname'] . "</span>";
                }
                ?>
            </div>
        </div>
<?php
    }
}
