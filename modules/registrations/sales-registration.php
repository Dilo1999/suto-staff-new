<?php
if (!defined('direct')) {
    die('Sorry');
}
?>

<div class="large-12 columns">
    <h4>PENDING REGISTRATIONS & STICKERS</h4>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <th>#</th>
                <th>Booked Date:</th>
                <th>Model/Product:</th>
                <th>Customer:</th>
                <th>Registration</th>
                <th>Roadworthiness</th>
                <th>Annual Fee</th>
                <th>Insurance</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $dispatchQuery = "SELECT mem.*, mem.id as member_id,
            modl.model_name, modl.built_year as model_year, modl.color as model_color, mempro.member_product_id, 
            loc.name as showroom, 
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
            WHERE (mem.status = 'approved' OR mem.status = 'agreement_signed')
            ORDER BY mem.booked_date DESC";

            $dispatchSql = $db->prepare($dispatchQuery);
            $dispatchSql->execute();
            $dispatchRows = $dispatchSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($dispatchRows as $dispatchRows) {
                echo "<tr>";

                echo "<td>                    
                <p class='radius label' style='color:white; background-color: green; margin-bottom:0px;'>CUS-" . sprintf('%06d', $dispatchRows['id']) . "</p>
                <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$dispatchRows['showroom']}</p>
                </td>";

                echo "<td>                        
                <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($dispatchRows['booked_date'])) . "</p>
                <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>{$dispatchRows['type']} - {$dispatchRows['sale_type']}</p>
                </td>";

                if (empty($dispatchRows['member_product_id'])) {
                    echo "<td style='color: red;'>{$dispatchRows['model_name']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>* NO PRODUCT ASSIGNED YET *</p></td>";
                } else {
                    echo "<td style='color: blue;'>{$dispatchRows['model']} <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color:grey'>{$dispatchRows['engine_no']} - {$dispatchRows['frame_no']}</p></td>";
                }

                echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $dispatchRows['id'] . "'>{$dispatchRows['fullname']}
                <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$dispatchRows['id_no']} - {$dispatchRows['contact_no']} {$dispatchRows['financer_name']}</p></td>";

                if (empty($dispatchRows['registration_number'])) {
                    //registrations//
                    $registrationQuery = "SELECT * FROM registrations WHERE product_id =:product_id";
                    $registrationSql = $db->prepare($registrationQuery);
                    $registrationSql->execute(array(':product_id' => $dispatchRows['product_id']));
                    $registrationCount = $registrationSql->rowCount();

                    if ($registrationCount > 0) {
                        $registrationRows = $registrationSql->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($registrationRows as $registrationRows) {
                            echo "<td><span class='radius success label' style='color:white'>Reg # : {$registrationRows['registration_number']} /Ref. # : {$registrationRows['reference']}</span></td>";
                        }
                    } else {
                        echo "<td><span class='radius alert label' style='color:white'>PENDING</span></td>";
                    }
                } else {
                    echo "<td><span class='radius success label' style='color:white'>{$dispatchRows['registration_number']}</span></td>";
                }
                /////////////////////////////////////////////


                //roadworthiness//
                $rwQuery = "SELECT * FROM roadworthiness WHERE product_id =:product_id";
                $rwSql = $db->prepare($rwQuery);
                $rwSql->execute(array(':product_id' => $dispatchRows['product_id']));
                $rwCount = $rwSql->rowCount();

                if ($rwCount > 0) {
                    $rwRows = $rwSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rwRows as $rwRows) {
                        echo "<td>" . $rwRows['from_date'] . "/" . $rwRows['to_date'] . "</td>";
                    }
                } else {
                    echo "<td><span class='radius alert label' style='color:white'>PENDING</span></td>";
                }
                /////////////////////////////////////////////

                //annual_fee//
                $annualQuery = "SELECT * FROM annual_fee WHERE product_id =:product_id";
                $annualSql = $db->prepare($annualQuery);
                $annualSql->execute(array(':product_id' => $dispatchRows['product_id']));
                $annualCount = $annualSql->rowCount();

                if ($annualCount > 0) {
                    $annualRows = $annualSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($annualRows as $annualRows) {
                        echo "<td>" . $annualRows['from_date'] . "/" . $annualRows['to_date'] . "</td>";
                    }
                } else {
                    echo "<td><span class='radius alert label' style='color:white'>PENDING</span></td>";
                }
                /////////////////////////////////////////////


                //insurance//
                $insuranceQuery = "SELECT * FROM insurance WHERE product_id =:product_id";
                $insuranceSql = $db->prepare($insuranceQuery);
                $insuranceSql->execute(array(':product_id' => $dispatchRows['product_id']));
                $insuranceCount = $insuranceSql->rowCount();

                if ($insuranceCount > 0) {
                    $insuranceRows = $insuranceSql->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($insuranceRows as $insuranceRows) {
                        echo "<td>" . $insuranceRows['from_date'] . "/" . $insuranceRows['to_date'] . "</td>";
                    }
                } else {
                    echo "<td><span class='radius alert label' style='color:white'>PENDING</span></td>";
                }
                /////////////////////////////////////////////




                echo "</tr>";
            }
            ?>
        </tbody>
    </table>
</div>


<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">

    if (window.history.replaceState) {
		window.history.replaceState(null, null, window.location.href);
	}
	
    $(document).ready(function() {
        $('#example').DataTable({
            lengthChange: true,
            responsive: true,
            searching: true,
            scrollX: false,
            lengthMenu: [
                [50, 100, 250, -1],
                [50, 100, 250, 'All'],
            ],
            order: [
                [0, 'desc']
            ],
        });
    });

    $("a.payments").colorbox({
        onComplete: function() {

        }
    });
</script>