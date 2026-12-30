<link rel="stylesheet" href="../../staff/stylesheets/normalize.css" />
<link rel="stylesheet" href="../../staff/stylesheets/app.css" />

<style>
    table {
        border: 1px black solid;
        font-size: 8px;
    }

    .masterrow {
        width: 148.5mm;
        height: 210mm;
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
    $locationName = '';
    $locationAddress = '';
    $locationContact = '';
    $locationEmail = '';

    $registration_number = "";
    $model_name = "";
    $fullname = "";
    $contact_no = "";
    $address = "";
    $engine_no = "";
    $frame_no = "";
    $color = "";


    $regQuery = "SELECT regh.*,	
    modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
    mem.booked_date, mem.type, mem.sale_type, mem.id as member_id, mem.id_no, mem.fullname, mem.contact_no, mem.financer_id, mem.address,
    loc.title as locationName, loc.address as locationAddress, loc.contact as locationContact, loc.email as locationEmail,
    staff.fullname as staffname, 
    cop.financer_name, 
    pro.id as product_id, pro.engine_no, pro.frame_no, pro.color, pro.name as model, pro.registration_number
    FROM reg_handovers as regh			
    LEFT JOIN member_products as mempro on regh.product_id = mempro.product_id AND regh.member_id = mempro.member_id
    LEFT JOIN members as mem on mempro.member_id = mem.id	  
    LEFT JOIN products as pro on mempro.product_id = pro.id
    LEFT JOIN models as modl on mem.model_id = modl.model_id
    LEFT JOIN locations as loc on mem.agent_id = loc.id
    LEFT JOIN sales_staff as staff on mem.registered_by = staff.id
    LEFT JOIN financer as cop on mem.financer_id = cop.financer_id			
    WHERE regh.reg_handover_id=:reg_handover_id
    LIMIT 1;";

    $regSql = $db->prepare($regQuery);
    $regSql->execute(array(':reg_handover_id' => $_GET['id']));
    $regRows = $regSql->fetchAll(PDO::FETCH_ASSOC);

    foreach ($regRows as $regRows) {

        $type = $regRows['type'];
        $sale_type = $regRows['sale_type'];

        $locationName = $regRows['locationName'];
        $locationAddress = $regRows['locationAddress'];
        $locationContact = $regRows['locationContact'];
        $locationEmail = $regRows['locationEmail'];

        $registration_number = $regRows['registration_number'];
        $model_name = $regRows['model_name'];
        $fullname = $regRows['fullname'];
        $id_no = $regRows['id_no'];
        $contact_no = $regRows['contact_no'];

        $address = $regRows['address'];
        $engine_no = $regRows['engine_no'];
        $frame_no = $regRows['frame_no'];
        $color = $regRows['color'];
    }
?>
    <div class="masterrow">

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
            <div class="col-100" style="margin: 15px; text-align: center; border-top:1px solid black; border-bottom:1px solid black;">
                <span style="font-size: 30px; font-weight: bolder;">REGISTRATION HANDOVER</span>
            </div>
        </div>

        <div class="temprow">
            <div class="col-50">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Type</td>
                        <td style='text-align: right; font-weight: bold; text-transform: uppercase; '><?php echo $type; ?> | <?php echo $sale_type; ?></td>
                    </tr>
                </table>
            </div>

            <div class="col-50">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Reg #</td>
                        <td style='text-align: right; font-weight: bold; text-transform: uppercase; '><?php echo $registration_number; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="temprow">
            <div class="col-100">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Model</td>
                        <td style='text-align: right'><?php echo $model_name; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="temprow">
            <div class="col-50">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>ID Card #</td>
                        <td style='text-align: right'><?php echo $id_no; ?></td>
                    </tr>
                </table>
            </div>

            <div class="col-50">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Contact #</td>
                        <td style='text-align: right'><?php echo $contact_no; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="temprow">
            <div class="col-100">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Name</td>
                        <td style='text-align: right'><?php echo $fullname; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="temprow">
            <div class="col-100">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Address</td>
                        <td style='text-align: right'><?php echo $address; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="temprow">
            <div class="col-50">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Engine #</td>
                        <td style='text-align: right'><?php echo $engine_no; ?></td>
                    </tr>
                </table>
            </div>

            <div class="col-50">
                <table border="0.5" style="width:100%">
                    <tr>
                        <td>Chesis #</td>
                        <td style='text-align: right'><?php echo $frame_no; ?></td>
                    </tr>
                </table>
            </div>
        </div>



        <div class="temprow">
            <div class="col-100">
                <h5>ADMINISTRATION CHECKLIST:</h5>
                <table style="width:100%">
                    <tr>
                        <td>[ ] Key Hand-Over</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="temprow">
            <div class="col-100">
                <h5>RECEIVED BY:</h5>
                <table style="width:100%">
                    <tr>
                        <td>Name : </td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Contact # :</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Sign :<br><br><br><br></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Date :</td>
                        <td></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="temprow lastdiv" style="position: fixed; bottom: 0;">
            <div class="col-100">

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

    </div>

<?php
}
?>

<script type="text/javascript">
    $(document).ready(function() {
        window.print();
    });
</script>