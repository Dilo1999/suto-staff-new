<?php
if (!defined('direct')) {
    die('Sorry no direct access');
}
?>
<div class="large-12 columns">
    <h4>ASSIGN PRODUCTS TO CUSTOMER</h4>

    <table id="example" class="display nowrap" style="width:100%;">
        <thead>
            <tr>
                <th>#</th>
                <th>Booked Date:</th>
                <th>Model:</th>
                <th>Customer:</th>
                <th>Booked By:</th>
                <th>Status</th>
                <th>Product:</th>
                <th style='text-align: right;'>Price/Advance:</th>
                <th style='text-align: right;'>Paid Amount:</th>
                <th style='text-align: right;'>Balance Amount:</th>
                <th style='text-align: right;'>Count Down</th>
                <th style='text-align: right;'>Actions:</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $memberQuery = "SELECT mem.*, 
            modl.model_name, modl.built_year as model_year, modl.color as model_color, 
            mempro.member_product_id, 
            loc.id as location_id, 
            loc.name as showroom, 
            pro.id as product_id, pro.name as model, pro.engine_no, pro.frame_no, pro.color, staff.id as staff_id, 
            staff.fullname as staff, 
            mem.type, mem.booking_expire_date, cop.financer_name
            FROM members as mem
            LEFT JOIN models as modl on mem.model_id = modl.model_id
            LEFT JOIN member_products as mempro on mem.id = mempro.member_id
            LEFT JOIN products as pro on mempro.product_id = pro.id
            LEFT JOIN locations as loc on mem.agent_id = loc.id
            JOIN sales_staff as staff on mem.registered_by = staff.id
            LEFT JOIN financer as cop on mem.financer_id = cop.financer_id
            WHERE mem.status IN ('agreement_signed', 'approved') AND ISNULL(mempro.member_product_id)
            ORDER BY mem.booked_date";

            $memberSql = $db->prepare($memberQuery);
            $memberSql->execute();
            $memberRows = $memberSql->fetchAll(PDO::FETCH_ASSOC);

            foreach ($memberRows as $memberRows) {
                $paid = 0;

                echo "<tr>";
                if ($memberRows['type'] == 'corporate') {

                    $price = (float) $memberRows['sale_price'] - (float) $memberRows['max_discount'];
                    $balance = $price - $paid;

                    echo "<td>
                    <p class='radius label' style='color:white; background-color: purple; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                    echo "<td>
                    <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: purple;'>CORPORATE {$memberRows['financer_name']}</p>
                    </td>";

                    echo "<td style='color: blue; font-weight:bold;'>{$memberRows['model_name']}</td>";

                    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']} {$memberRows['financer_name']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}";

                    echo "</p></td>";
                    echo "<td>{$memberRows['staff']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>
                    </td>";

                    echo "<td style='text-transform: capitalize; color:blue;}'>{$memberRows['status']}</td>";
                    echo "<td style='color:red;'>Pending</td>";

                    echo "<td style='text-align: right;'>" . number_format($price, 2) . "</td>";
                    echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";
                    if ($balance > 0) {
                        echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . "</td>";
                    } else {
                        echo "<td style='text-align: right;'>" . number_format($balance, 2) . "</td>";
                    }
                    $toDate = new DateTime($memberRows['booked_date']);
                    $nowDate = new DateTime();
                    $difDays = (array) date_diff($toDate, $nowDate);
                    echo "<td>" . $difDays['days'] . "</td>";
                    echo "<td style='text-align: right;'>
                    <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "assign-product/" . $memberRows['id'] . "'>Assign</a>
                    </td>";
                } else if ($memberRows['type'] == 'cash') {

                    $price = (float) $memberRows['sale_price'] - (float) $memberRows['max_discount'];

                    $payQuery = "SELECT sum(amount) as paidAmount                    
                    FROM payments                    
                    WHERE user=:member_id and (type = 'first' || type = 'cash' || type = 'bookingfee')
                    LIMIT 1";

                    $paySql = $db->prepare($payQuery);
                    $paySql->execute(array(':member_id' => $memberRows['id']));
                    $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                    $paid = (float) $payRows['paidAmount'];
                    $balance = $price - $paid;

                    echo "<td>
                    <p class='radius label' style='color:white; background-color: green; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                    echo "<td>
                    <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: green;'>CASH {$memberRows['financer_name']}</p>
                    </td>";

                    echo "<td style='color: blue; font-weight:bold;'>{$memberRows['model_name']}</td>";

                    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']} {$memberRows['financer_name']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}</p></td>";

                    echo "<td>{$memberRows['staff']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>
                    </td>";

                    echo "<td style='text-transform: capitalize; color:blue;}'>{$memberRows['status']}</td>";
                    echo "<td style='color:red;'>Pending</td>";

                    echo "<td style='text-align: right;'>" . number_format($price, 2) . "</td>";
                    echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";
                    if ($balance > 0) {
                        echo "<td style='color: red; font-weight: bold; text-align: right;'>" . number_format($balance, 2) . "</td>";
                    } else {
                        echo "<td style='text-align: right;'>" . number_format($balance, 2) . "</td>";
                    }

                    $toDate = new DateTime($memberRows['booked_date']);
                    $nowDate = new DateTime();
                    $difDays = (array) date_diff($toDate, $nowDate);
                    echo "<td style='text-align: right;'>" . $difDays['days'] . "</td>";
                    echo "<td style='text-align: right;'>
                    <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "assign-product/" . $memberRows['id'] . "'>Assign</a>
                    </td>";
                } else {

                    $price = (float) $memberRows['min_advance'];

                    $payQuery = "SELECT sum(amount) as paidAmount                    
                    FROM payments                    
                    WHERE user=:member_id and (type = 'first' || type = 'bookingfee' || type = 'additionaladvance')
                    LIMIT 1";

                    $paySql = $db->prepare($payQuery);
                    $paySql->execute(array(':member_id' => $memberRows['id']));
                    $payRows = $paySql->fetch(PDO::FETCH_ASSOC);
                    $paid = (float) $payRows['paidAmount'];

                    $balance = ($price - $paid) > 0 ? ($price - $paid) : 0;

                    echo "<td>
                    <p class='radius label' style='color:white; background-color: blue; margin-bottom:0px;'>CUS-" . sprintf('%06d', $memberRows['id']) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['showroom']}</p>
                    </td>";

                    echo "<td>
                    <p style='margin-bottom:0px;'>" . date('Y-m-d H:i:s', strtotime($memberRows['booked_date'])) . "</p>
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: blue;'>INSTALLMENT {$memberRows['financer_name']}</p>
                    </td>";

                    echo "<td style='color: blue; font-weight:bold;'>{$memberRows['model_name']}</td>";
                    echo "<td style='color: blue;'><a class='payments' href='" . $siteurl . "api.php?type=viewCustomer&id=" . $memberRows['id'] . "'>{$memberRows['fullname']} {$memberRows['financer_name']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px;'>{$memberRows['id_no']} - {$memberRows['contact_no']}</p></td>";

                    echo "<td>{$memberRows['staff']}
                    <p style='font-size: 9px; text-transform: uppercase; margin-bottom:0px; color: red; font-weight: bold;'>Expire : {$memberRows['booking_expire_date']}</p>
                    </td>";

                    echo "<td style='text-transform: capitalize; color:blue;}'>{$memberRows['status']}</td>";
                    echo "<td style='color:red;'>Pending</td>";

                    echo "<td style='text-align: right;'>" . number_format($price, 2) . "</td>";
                    echo "<td style='text-align: right;'>" . number_format($paid, 2) . "</td>";
                    if ($balance > 0) {
                        echo "<td style='color: red; font-weight: bold;'>" . number_format($balance, 2) . "</td>";
                    } else {
                        echo "<td style='text-align: right;'>" . number_format($balance, 2) . "</td>";
                    }

                    $toDate = new DateTime($memberRows['booked_date']);
                    $nowDate = new DateTime();
                    $difDays = (array) date_diff($toDate, $nowDate);
                    echo "<td style='text-align: right;'>" . $difDays['days'] . "</td>";
                    echo "<td style='text-align: right;'>
                    <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "assign-product/" . $memberRows['id'] . "'>Assign</a>
                    </td>";
                }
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
    var table;
    $(document).ready(function() {
        table = $('#example').DataTable({
            lengthChange: true,
            responsive: true,
            searching: true,
            scrollX: false,
            lengthMenu: [
                [50, 100, 250, 500, -1],
                [50, 100, 250, 500, 'All'],
            ],
        });
    });

    $("a.payments").colorbox({
        onComplete: function() {

        }
    });
</script>