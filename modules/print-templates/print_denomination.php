<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<link rel="stylesheet" href="../../staff/stylesheets/normalize.css" />
<link rel="stylesheet" href="../../staff/stylesheets/app.css" />
<style>
    .rightAlign {
        text-align: right;
    }

    table {
        border: none !important;
    }

    table tr td {
        padding: 0px;

    }

    table tr {
        background-color: white !important;
    }

    table thead tr td {
        color: black !important;
        font-weight: bold;
    }

    table tfoot tr th {
        color: black !important;
        font-weight: bold;
    }

    p {
        font-size: 11px;
        line-height: 1px;
        font-weight: bold;
    }

    legend {
        font-size: 10px;
    }

    @media print {
        .noPrint {
            display: none;
        }

    }
</style>
<?php

if (isset($_GET['id'])) {

    $denoQuery = "SELECT deno.*, loc.name as locationName, loc.address as locationAddress, loc.contact as locationContact, loc.email as locationEmail
    FROM denominations as deno
	JOIN locations as loc on deno.location_Id=loc.id     
    WHERE deno.denomination_Id=:denomination_Id  
    LIMIT 1";
    $denoSql = $db->prepare($denoQuery);
    $denoSql->execute(array(':denomination_Id' => $_GET['id']));
    $denoRows = $denoSql->fetchAll(PDO::FETCH_ASSOC);
    foreach ($denoRows as $denoRows) {

        $system_Cash = 0;
        $system_BankCard = 0;
        $system_BankTransfer = 0;
        $system_Cheque = 0;
        $system_Corporate = 0;
        $system_Waveoff = 0;
        $system_Refund = 0;
        $system_Total = 0;

        $payQuery = "SELECT pay.*, loc.id as location_Id, loc.name as location_Name
	    FROM payments as pay
	    JOIN locations as loc on pay.agent_id=loc.id
	    WHERE DATE(pay.payment_date)=DATE(:filterDate) AND pay.agent_id=:agent_id";

        $paySql = $db->prepare($payQuery);
        $paySql->execute(array(':filterDate' => $denoRows['denomination_Date'], ':agent_id' => $denoRows['location_Id']));
        $payRows = $paySql->fetchAll(PDO::FETCH_ASSOC);

        foreach ($payRows as $payRows) {

            if ($payRows['method'] == 'cash') {
                $system_Cash += (float) $payRows['amount'];
            } else if ($payRows['method'] == 'card') {
                $system_BankCard += (float) $payRows['amount'];
            } else if ($payRows['method'] == 'banktransfer') {
                $system_BankTransfer += (float) $payRows['amount'];
            } else if ($payRows['method'] == 'cheque') {
                $system_Cheque += (float) $payRows['amount'];
            } else if ($payRows['method'] == 'corporate') {
                $system_Corporate += (float) $payRows['amount'];
            } else if ($payRows['method'] == 'waveoff') {
                $system_Waveoff += (float) $payRows['amount'];
            } else {
                $system_Refund += (float) $payRows['amount'];
            }
            $system_Total += (float) $payRows['amount'];
        }

?>

        <div class="large-12 columns">

            <div class="large-12 columns">
                <div style="float: left; padding-top: 15px;">
                    <span style="font-size: 20px; font-weight: bolder;">LITUS AUTOMOBILES</span><br>
                    <span style="font-size: 10px;"><?php echo $denoRows['locationName']; ?> | <?php echo $denoRows['locationAddress']; ?></span><br>
                    <span style="font-size: 10px;"><?php echo $denoRows['locationContact']; ?> | <?php echo $denoRows['locationEmail']; ?></span>
                </div>

                <div style="float: right">
                    <img src="../images/LA.png" width="150">
                </div>
            </div>
            <br>
            <br>

            <div class="large-12 columns" style="margin: 10px; text-align: center; border-top:1px solid black; border-bottom:1px solid black;">
                <span style="font-size: 24px; font-weight: bolder;">DENOMINATION</span>
            </div>

            <div class="large-4 columns">

                <fieldset style="width: 100%;">
                    <legend>CASH PAYMENTS</legend>

                    <table style="width: 100%;">
                        <tr class='rightAlign'>
                            <td>1000 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_1000']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_1000'] * 1000), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>500 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_500']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_500'] * 500), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>100 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_100']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_100'] * 100), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>50 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_50']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_50'] * 50), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>20 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_20']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_20'] * 20), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>10 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_10']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_10'] * 10), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>5 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_5']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_5'] * 5), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>2 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_2']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_2'] * 2), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>1 x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_1']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['note_1'] * 1), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Coin x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['note_Coins']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format((float)$denoRows['note_Coins'] / 100, 2); ?></p>
                            </td>
                        </tr>
                    </table>
                </fieldset>

                <fieldset style="width: 100%;">
                    <legend>OTHER PAYMENTS</legend>

                    <table style="width: 100%;">
                        <tr class='rightAlign'>
                            <td>Bank Card x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['bankcard_Transaction']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['bankcard_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Cheque x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo (float)$denoRows['cheque_Transaction']; ?></p>
                            </td>
                            <td> = </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['cheque_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                    </table>
                </fieldset>
            </div>

            <div class="large-4 columns">

                <fieldset style="width: 100%;">
                    <legend>SYSTEM/DENOMINATION COMPARISONS</legend>
                    <table style="width: 100%;">
                        <tr class='rightAlign'>
                            <td></td>
                            <td>System</td>
                            <td>Denomination</td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Cash x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$system_Cash), 2); ?></p>
                            </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['cash_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>BankCard x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$system_BankCard), 2); ?></p>
                            </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['bankcard_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Cheque x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$system_Cheque), 2); ?></p>
                            </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['cheque_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>BankTrasfer x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$system_BankTransfer), 2); ?></p>
                            </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['banktrasfer_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Corporate x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$system_Corporate), 2); ?></p>
                            </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['corporate_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Wave-Off x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$system_Waveoff), 2); ?></p>
                            </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['waveoff_Transaction']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Refund x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$system_Refund), 2); ?></p>
                            </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['refund_Transaction']), 2); ?></p>
                            </td>
                        </tr>

                    </table>
                </fieldset>

                <fieldset style="width: 100%;">
                    <legend>SHORT/EXCESS COMPARISONS</legend>
                    <table style="width: 100%;">
                        <tr class='rightAlign'>
                            <td>Total Payments x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['total_Amount']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>System Payments x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['system_Amount']), 2); ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Short/Excess x : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;"><?php echo number_format(((float)$denoRows['difference_Amount']), 2); ?></p>
                            </td>
                        </tr>
                    </table>
                </fieldset>
            </div>

            <div class="large-4 columns">
                <fieldset style="width: 100%;">
                    <legend>AUTHORIZATION</legend>
                    <table style="width: 100%;">
                        <tr class='rightAlign'>
                            <td>Date : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;" id="lbl_Denomination_Date"><?php echo $denoRows['denomination_Date']; ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Location : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;" id="lbl_Location_Name"><?php echo $denoRows['locationName']; ?></p>
                            </td>
                        </tr>
                        <tr class='rightAlign'>
                            <td>Remarks : </td>
                            <td>
                                <p style="margin-bottom: 0px;font-weight: 500;" id="lbl_Location_Name"><?php echo $denoRows['remarks']; ?></p>
                            </td>
                        </tr>
                    </table>
                </fieldset>
            </div>

        </div>
        <hr>
<?php
    }
}
