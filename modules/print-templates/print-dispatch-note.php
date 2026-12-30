<link rel="stylesheet" href="../../staff/stylesheets/normalize.css" />
<link rel="stylesheet" href="../../staff/stylesheets/app.css" />

<style>
    table {
        border-color: #000;
        font-size: 8px;
    }

    .temprow {
        width: 100%;
        display: flex;
        -ms-flex-wrap: wrap;
        /* IE10 */
        flex-wrap: wrap;
    }

    .col-25 {
        -ms-flex: 25%;
        /* IE10 */
        flex: 25%;
    }

    .col-50 {
        -ms-flex: 50%;
        /* IE10 */
        flex: 50%;
    }

    .col-75 {
        -ms-flex: 75%;
        /* IE10 */
        flex: 75%;
    }

    .col-100 {
        -ms-flex: 100%;
        /* IE10 */
        flex: 100%;
    }

    .col-25,
    .col-50,
    .col-75,
    .col-100 {
        padding-left: 10px;
        padding-right: 10px;
    }


    @media print {
        .noPrint {
            display: none;
            white-space: nowrap;
        }
    }
</style>
<?php
if (isset($_GET['id'])) {
    $ctype = "";
    $product_id = "";
    $booked_date = "";
    $customer_name = "";
    $customer_id = "";
    $contact_no = "";
    $address = "";

    $released_to = "";
    $released_id = "";
    $released_contact = "";
    $released_address = "";
    $agreement_number = "";
    $delivered_date = "";

    $modelname = "";
    $color = "";
    $frame_no = "";
    $engine_no = "";
    $registration_number = "";

    $annualfee_from = "";
    $annualfee_to = "";
    $roadworthiness_from = "";
    $roadworthiness_to = "";
    $insurance_from = "";
    $insurance_to = "";

    $locationName = "";
    $locationAddress = "";
    $locationContact = "";
    $locationEmail = "";

    $existMemberQuery = "SELECT mem.*, 
    loc.title as locationName, loc.address as locationAddress, loc.contact as locationContact, loc.email as locationEmail,
    pro.id as product_id, pro.name as model, pro.engine_no, pro.frame_no, pro.color, pro.registration_number,
    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id,
    fin.financer_name
    FROM members as mem        
    LEFT JOIN member_products as mempro on mem.id=mempro.member_id
    LEFT JOIN products as pro on mempro.product_id=pro.id
    LEFT JOIN locations as loc on mem.agent_id = loc.id
    LEFT JOIN models as modl on mem.model_id = modl.model_id 
    LEFT JOIN financer as fin on mem.financer_id  = fin.financer_id 
    WHERE mem.id=:member_id 
    LIMIT 1";

    $existMemberSql = $db->prepare($existMemberQuery);
    $existMemberSql->execute(array(':member_id' => $_GET['id']));
    $existMemberRows = $existMemberSql->fetchAll(PDO::FETCH_ASSOC);

    foreach ($existMemberRows as $existMemberRows) {

        $locationName = $existMemberRows['locationName'];
        $locationAddress = $existMemberRows['locationAddress'];
        $locationContact = $existMemberRows['locationContact'];
        $locationEmail = $existMemberRows['locationEmail'];

        $booked_date = $existMemberRows['booked_date'];
        $type = $existMemberRows['type'];
        $sale_type = $existMemberRows['sale_type'];
        $product_id = $existMemberRows['product_id'];

        $customer_name = $existMemberRows['fullname'];
        $customer_id = $existMemberRows['id_no'];
        $contact_no = $existMemberRows['contact_no'];
        $address = $existMemberRows['address'];

        $financer_name = $existMemberRows['financer_name'];

        $released_to = $existMemberRows['released_to'];
        $released_id = $existMemberRows['released_id'];
        $released_contact = $existMemberRows['released_contact'];
        $released_address = $existMemberRows['released_address'];

        $modelname = $existMemberRows['model'];
        $color = $existMemberRows['color'];
        $engine_no = $existMemberRows['engine_no'];
        $frame_no = $existMemberRows['frame_no'];
        $registration_number = $existMemberRows['registration_number'];

        //Annul Fee
        $annualfeeQuery = "SELECT * FROM annual_fee WHERE product_id=:product_id LIMIT 1";
        $annualfeeSql = $db->prepare($annualfeeQuery);
        $annualfeeSql->execute(array(':product_id' => $product_id));
        $annualfeeRows = $annualfeeSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($annualfeeRows as $annualfeeRows) {
            $annualfee_from = $annualfeeRows['from_date'];
            $annualfee_to = $annualfeeRows['to_date'];
        }

        //Roadworthiness
        $roadworthinessQuery = "SELECT * FROM roadworthiness WHERE product_id=:product_id LIMIT 1";
        $roadworthinessSql = $db->prepare($roadworthinessQuery);
        $roadworthinessSql->execute(array(':product_id' => $product_id));
        $roadworthinessRows = $roadworthinessSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($roadworthinessRows as $roadworthinessRows) {
            $roadworthiness_from = $roadworthinessRows['from_date'];
            $roadworthiness_to = $roadworthinessRows['to_date'];
        }

        //Insurance
        $insuranceQuery = "SELECT * FROM insurance WHERE product_id=:product_id LIMIT 1";
        $insuranceSql = $db->prepare($insuranceQuery);
        $insuranceSql->execute(array(':product_id' => $product_id));
        $insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
        foreach ($insuranceRows as $insuranceRows) {
            $insurance_from = $insuranceRows['from_date'];
            $insurance_to = $insuranceRows['to_date'];
        }
    }
?>

    <div class="temprow">
        <div class="col-50">
            <div style="float: left">
                <span style="font-size: 24px; font-weight: bolder; text-transform: uppercase;">LITUS AUTOMOBILES</span><br>
                <span style="font-size: 12px;"><?php echo $locationName; ?> | <?php echo $locationAddress; ?></span><br>
                <span style="font-size: 12px;"><?php echo $locationContact; ?> | <?php echo $locationEmail; ?></span>
            </div>
        </div>
        <div class="col-50">
            <div style="float: right">
                <img src="../images/LA.png" width="150">
            </div>
        </div>
    </div>

    <div class="temprow">
        <div class="col-100" style="margin: 10px; text-align: center; border-top:1px solid black;">
            <span style="font-size: 30px; font-weight: bolder;">DISPATCH NOTE</span>
        </div>
    </div>

    <div class="temprow">
        <div class="col-100">
            <table border="1" style="width:100%">
                <tr>
                    <td>Dealer:</td>
                    <td style='font-weight: bold;'>LITUS AUTOMOBILES PVT LTD</td>
                </tr>
                <tr>
                    <td>Booked Date:</td>
                    <td><?php echo date('l jS \of F Y', strtotime($booked_date)) ?></td>
                </tr>
                <tr>
                    <td>Type:</td>
                    <td style='text-transform: capitalize;'><?php echo $type; ?> | <?php echo $sale_type ?></td>
                </tr>
                <tr>
                    <td>Customer:</td>
                    <td>
                        <?php
                        if ($type == 'corporate') {
                            echo "{$customer_name} ($customer_id) ($contact_no) - $financer_name";
                        } else {
                            echo "{$customer_name} ($customer_id) ($contact_no)";
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>Model/Color:</td>
                    <td><?php echo $modelname; ?></td>
                </tr>
                <tr>
                    <td>Engine #:</td>
                    <td style='font-weight: bold;'><?php echo $engine_no; ?></td>
                </tr>
                <tr>
                    <td>Frame #:</td>
                    <td style='font-weight: bold;'><?php echo $frame_no; ?></td>
                </tr>
                <tr>
                    <td>Registration #</td>
                    <td style='font-weight: bold;'><?php echo $registration_number; ?></span></td>
                </tr>
                <tr>
                    <td>Annul Fee</td>
                    <td>
                        <?php
                        if ($annualfee_from != "") {
                            echo "Valid From : $annualfee_from - To : $annualfee_to";
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>Roadworthiness</td>
                    <td>
                        <?php
                        if ($roadworthiness_from != "") {
                            echo "Valid From : $roadworthiness_from - To : $roadworthiness_to";
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>Insurance</td>
                    <td>
                        <?php
                        if ($insurance_from != "") {
                            echo "Valid From : $insurance_from - To : $insurance_to";
                        }
                        ?>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="temprow">
        <div class="col-100">
            <h5>ADMINISTRATION CHECKLIST:</h5>
            <table style="width:100%">
                <tr>
                    <td>Board Drill</td>
                    <td>[ ] Yes</td>
                    <td>[ ] No</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="temprow">
        <div class="col-100">
            <h5>SERVICE-CENTER CHECKLIST:</h5>
            <table style="width:100%">
                <tr>
                    <td>[ ] Engine Oil Check</td>
                    <td>[ ] Gear Oil Check</td>
                    <td>[ ] Coolant Check</td>
                </tr>
                <tr>
                    <td>[ ] Cover/Bolts Check</td>
                    <td>[ ] Kicker Check</td>
                    <td>[ ] Battery Check</td>
                </tr>
                <tr>
                    <td>[ ] Annul Fee Sticker</td>
                    <td>[ ] Roadworthiness Sticker</td>
                    <td>[ ] Insurance Sticker</td>
                </tr>
                <tr>
                    <td>[ ] Owner's Manual</td>
                    <td>[ ] Tool Kit</td>
                    <td>[ ] Keys/Remote</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="temprow">
        <div class="col-100">
            <p style="font-size:10px;">TERMS AND CONDITIONS<br>
                1. Customer is recommended to inspect and check the goods properly prior to the dispatch.<br>
                2. If the goods are dispatched, they are not refundable as per the LITUS return policy.
            </p>
        </div>
    </div>

    <div class="temprow lastdiv" style="position: fixed; bottom: 0;">
        <div class="col-100">
            <table style="width:100%">
                <tr>
                    <td>Dealer</td>
                    <td>Recieved By</td>
                </tr>
                <tr>
                    <td>Name : <br><br></td>
                    <td>Name : <br><br></td>
                </tr>
                <tr>
                    <td>Date : </td>
                    <td>Date : </td>
                </tr>
            </table>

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
            <br>
            <?php
            $staffQuery = "SELECT * FROM sales_staff WHERE id =:staff_id LIMIT 1";
            $staffSql = $db->prepare($staffQuery);
            $staffSql->execute(array(':staff_id' =>  $_SESSION['staff_id']));
            $staffRows = $staffSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($staffRows as $staffRows) {
                echo "<p style='font-size:7px; text-align: center;'>Printed On : " . date('l jS \of F Y h:i:s A') . " by " . $staffRows['fullname'] . "</p>";
            }
            ?>
        </div>
    </div>


<?php
}
?>

<script type="text/javascript">
    $(document).ready(function() {
        window.print();
    });
</script>