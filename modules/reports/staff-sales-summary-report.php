<?php
if (!defined('direct')) {
    die('Sorry');
}
?>

<div class="large-12 columns">
    <h5>SALES STAFF SUMMARY REPORT</h5>

    <form action="" method="post">
        <div class="large-2 columns">
            <label for="">From Date:</label>
            <input type="text" class="date" id="from_date" name="from_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
            <label for="">To Date:</label>
            <input type="text" class="date" id="to_date" name="to_date" value="<?php echo date('Y-m-d H:i:s'); ?>">
        </div>

        <div class="large-2 columns">
            <label for="">Staff :</label>
            <select id="staff_referral" name="staff_referral">
                <option value="all" selected>All Staffs</option>
                <?php
                $sql2 = "SELECT * FROM sales_staff WHERE status = '1' ORDER by fullname asc";
                $q2 = $db->prepare($sql2);
                $q2->execute();
                $rows2 = $q2->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows2 as $row2) {
                    echo "<option value='{$row2['fullname']}'>{$row2['fullname']}</option>";
                }
                ?>
            </select>
            <br>
        </div>


        <div class="large-2 columns">
            <button name="submit" class="button small warning" type="submit">Generate</button>
            <button type="button" class="button small success" id="export_button">Export</button>
        </div>

    </form>

    <?php
    if (isset($_POST['submit'])) {
        echo "<div class='large-12 columns'>";
        echo "<table class='display' style='width:100%; text-transform: capitalize;' id='example'>";
        echo "<thead>";
        echo "<tr>";
        echo "<td>Staff</td>		
		<td>Type</td>	
        <td>Sub-Type</td>	
		<td style='text-align:right;'>Sale Count</td>				
		<td style='text-align:right;'>Price</td>
		<td style='text-align:right;'>Max. Discount</td>
        <td style='text-align:right;'>Special. Discount</td>
		<td style='text-align:right;'>Amount</td>		
        <td style='text-align:right;'>Paid</td>
        <td style='text-align:right;'>Balance</td>        				
		</tr></thead>";

        $memRows = [];
        if ($_POST['staff_referral'] == 'all') {

            $memQuery = "SELECT mem.staff_referral, mem.type, mem.sale_type, COUNT(mem.id) as saleCount,
            SUM(mem.sale_price) as sale_price, 
            SUM(mem.max_discount) as max_discount,		
            SUM(mem.special_discount) as special_discount,	
            @subtotal := SUM(mem.sale_price - (mem.max_discount + mem.special_discount)) as principle,
            @paidAmount := (SELECT sum(amount) FROM payments WHERE user=mem.id AND type IN ('first', 'cash', 'bookingfee', 'additionaladvance') GROUP BY user LIMIT 1) as paidAmount,
            @balanceAmount := (SUM(mem.sale_price - (mem.max_discount + mem.special_discount)) - (SELECT sum(amount) FROM payments WHERE user=mem.id AND type IN ('first', 'cash', 'bookingfee', 'additionaladvance') GROUP BY user LIMIT 1)) as balanceAmount			
            FROM members as mem
            LEFT JOIN member_products as mempro on mem.id = mempro.member_id
            LEFT JOIN products as pro on mempro.product_id = pro.id
            LEFT JOIN models as modl on pro.model_id = modl.model_id
            JOIN locations as loc on mem.agent_id = loc.id
            JOIN sales_staff as staff on mem.registered_by = staff.id
            WHERE DATE(mem.booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.status IN('pending', 'booked', 'approved', 'agreement_signed', 'sold')
            GROUP BY mem.type, mem.sale_type, mem.staff_referral
            ORDER by mem.booked_date DESC";

            $memSql = $db->prepare($memQuery);
            $memSql->execute(array(':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
            $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
        } else {

            $memQuery = "SELECT mem.staff_referral, mem.type, mem.sale_type, COUNT(mem.id) as saleCount,
            SUM(mem.sale_price) as sale_price, 
            SUM(mem.max_discount) as max_discount,		
            SUM(mem.special_discount) as special_discount,	
            @subtotal := SUM(mem.sale_price - (mem.max_discount + mem.special_discount)) as principle,
            @paidAmount := (SELECT sum(amount) FROM payments WHERE user=mem.id AND type IN ('first', 'cash', 'bookingfee', 'additionaladvance') GROUP BY user LIMIT 1) as paidAmount,
            @balanceAmount := (SUM(mem.sale_price - (mem.max_discount + mem.special_discount)) - (SELECT sum(amount) FROM payments WHERE user=mem.id AND type IN ('first', 'cash', 'bookingfee', 'additionaladvance') GROUP BY user LIMIT 1)) as balanceAmount			
            FROM members as mem
            LEFT JOIN member_products as mempro on mem.id = mempro.member_id
            LEFT JOIN products as pro on mempro.product_id = pro.id
            LEFT JOIN models as modl on pro.model_id = modl.model_id
            JOIN locations as loc on mem.agent_id = loc.id
            JOIN sales_staff as staff on mem.registered_by = staff.id
            WHERE mem.staff_referral=:staff_referral AND DATE(mem.booked_date) BETWEEN DATE(:from_date) AND DATE(:to_date) AND mem.status IN('pending', 'booked', 'approved', 'agreement_signed', 'sold')
            GROUP BY mem.type, mem.sale_type, mem.staff_referral
            ORDER by mem.booked_date DESC";

            $memSql = $db->prepare($memQuery);
            $memSql->execute(array(':staff_referral' => $_POST['staff_referral'], ':from_date' => $_POST['from_date'], ':to_date' => $_POST['to_date']));
            $memRows = $memSql->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($memRows as $memRows) {
            echo "<tr>";
            echo "<td>" . $memRows['staff_referral'] . "</td>";
            echo "<td style='text-transform: capitalize;'>" . $memRows['type'] . "</td>";
            echo "<td style='text-transform: capitalize;'>" . $memRows['sale_type'] . "</td>";
            echo "<td style='text-align:right;'>" . $memRows['saleCount'] . "</td>";
            echo "<td style='text-align:right;'>" . number_format($memRows['sale_price'], 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($memRows['max_discount'], 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($memRows['special_discount'], 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($memRows['principle'], 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($memRows['paidAmount'], 2) . "</td>";
            echo "<td style='text-align:right;'>" . number_format($memRows['balanceAmount'], 2) . "</td>";
            echo "</tr>";
        }

        echo "<tbody>
		<tfoot>
		<tr>
		<th></th>
		<th></th>
        <th></th>
        <th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>	       
		<th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>	
		<th style='text-align: right;'></th>	        			
		</tr>		
		</tfoot>
		</table>		
		<br>";
    }
    ?>
    <hr>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.minimalect.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://unpkg.com/xlsx@0.15.1/dist/xlsx.full.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    var table;
    $(document).ready(function() {

        $('.date').appendDtpicker({
            current: new Date(),
            dateFormat: "YYYY-MM-DD",
            dateOnly: true,
            closeOnSelected: true,
        });

        table = $('#example').DataTable({
            info: false,
            paging: false,
            lengthChange: false,
            responsive: true,
            searching: false,
            scrollX: false,
            lengthMenu: [
                [-1],
                ['All'],
            ],
            order: [
                [0, 'asc']
            ],
            footerCallback: function(row, data, start, end, display) {
                var api = this.api(),
                    data;

                var saleCount = 0;
                var sale_price = 0;
                var max_discount = 0;
                var special_discount = 0;
                var principle = 0;
                var paidAmount = 0;
                var balanceAmount = 0;

                // converting to interger to find total
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };

                var saleCount = api.column(3).data().reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
                var sale_price = api.column(4).data().reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
                var max_discount = api.column(5).data().reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
                var special_discount = api.column(6).data().reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
                var principle = api.column(7).data().reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
                var paidAmount = api.column(8).data().reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);
                var balanceAmount = api.column(9).data().reduce(function(a, b) {
                    return intVal(a) + intVal(b);
                }, 0);

                // Update footer by showing the total with the reference of the column index 
                $(api.column(0).footer()).html('Total');
                $(api.column(3).footer()).empty().append(formatNumber(parseFloat(saleCount)));
                $(api.column(4).footer()).empty().append(formatNumber(parseFloat(sale_price).toFixed(2)));
                $(api.column(5).footer()).empty().append(formatNumber(parseFloat(max_discount).toFixed(2)));
                $(api.column(6).footer()).empty().append(formatNumber(parseFloat(special_discount).toFixed(2)));
                $(api.column(7).footer()).empty().append(formatNumber(parseFloat(principle).toFixed(2)));
                $(api.column(8).footer()).empty().append(formatNumber(parseFloat(paidAmount).toFixed(2)));
                $(api.column(9).footer()).empty().append(formatNumber(parseFloat(balanceAmount).toFixed(2)));
            }
        });
    });

    $("a.payments").colorbox({
        onComplete: function() {

        }
    });

    function formatNumber(num) {
        return num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,')
    }

    function fnExcelReport(type) {
        var data = document.getElementById('example');
        var file = XLSX.utils.table_to_book(data, {
            sheet: "sheet1"
        });
        XLSX.write(file, {
            bookType: type,
            bookSST: true,
            type: 'base64'
        });
        var fileName = "Total_Staff_Sales_Summary_Report.";
        XLSX.writeFile(file, fileName + type);
    }

    document.getElementById('export_button').addEventListener('click', () => {
        fnExcelReport('xlsx');
    });
</script>