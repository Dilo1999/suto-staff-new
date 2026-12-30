<?php
if (!defined('direct')) {
    die('Sorry no direct access');
}
?>
<style>
    .dropdownnew {
        display: inline-block;
        position: relative;
    }

    .dropdownnew-content {
        display: none;
        position: absolute;
        width: 100%;
        overflow: auto;
        box-shadow: 0px 10px 10px 0px rgba(0, 0, 0, 0.4);
    }

    .dropdownnew:hover .dropdownnew-content {
        display: block;
    }

    .dropdownnew-content a {
        display: block;
        color: #000000;
        padding: 5px;
        text-decoration: none;
    }

    .dropdownnew-content a:hover {
        color: #FFFFFF;
        background-color: #00A4BD;
    }
</style>

<div class="large-12 columns">
    <h4>AVAILABLE PRODUCTS</h4>

    <form action="" method="post" onsubmit="return validateFilter();">
        <div class="large-2 columns">
            <label for="">Location:</label>
            <select name="f_location" id="f_location">
                <option value="all" selected>All Locations</option>
                <?php
                $locationsQuery = "SELECT * FROM locations WHERE status = '1' ORDER BY name ASC";
                $locationsSql = $db->prepare($locationsQuery);
                $locationsSql->execute();
                $locationsRows = $locationsSql->fetchAll(PDO::FETCH_ASSOC);
                foreach ($locationsRows as $locationsRows) {
                    echo "<option value=" . $locationsRows['id'] . ">" . $locationsRows['name'] . "</option>";
                }
                ?>
            </select>
        </div>
        <button type="submit" name="btnFilterForm" class="button success tiny" style="margin-top: 16px;">Find</button>
    </form>

    <?php
    if (isset($_POST['btnFilterForm'])) {
        $f_location = ($_POST['f_location']);
    ?>
        <table id="example" class="display nowrap" style="width:100%;">
            <thead>
                <tr>
                    <th>Model</th>
                    <th style='text-align: right;'>Model Price</th>
                    <th style='text-align: right;'>Model Max. Discount</th>
                    <th style='text-align: right;'>Model Min. Advance</th>
                    <th style='text-align: right;'>Stock</th>
                    <th style='text-align: right;'>Booked</th>
                    <th style='text-align: right;'>Available</th>
                    <th style='text-align: right;'>Register</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $productRows = [];
                if ($f_location == 'all') {

                    $productQuery = "SELECT modl.model_id, modl.model_name, pro.conditions, pro.sale_type, pro.status, modlp.sale_price, modlp.min_advance, modlp.max_discount, COUNT(pro.id) as stockQty, 

                    (SELECT COUNT(mem.id) FROM members as mem 
                    LEFT JOIN member_products as mempro on mem.id = mempro.member_id 
                    WHERE mempro.member_product_id IS NULL AND mem.model_id = pro.model_id  AND mem.conditions = pro.conditions AND mem.sale_type = pro.sale_type AND mem.status NOT IN ('refunded', 'awaiting_refund', 'cancel')) as soldQty,
                                        
                    (COUNT(pro.id) - (SELECT COUNT(mem.id) FROM members as mem 
                    LEFT JOIN member_products as mempro on mem.id = mempro.member_id 
                    WHERE mempro.member_product_id IS NULL AND mem.model_id = pro.model_id  AND mem.conditions = pro.conditions AND mem.sale_type = pro.sale_type AND mem.status NOT IN ('refunded', 'awaiting_refund', 'cancel'))) as availableQty
                    
                    FROM products as pro 
                    JOIN models as modl on pro.model_id = modl.model_id 
                    JOIN model_prices as modlp on modl.model_id = modlp.model_id && modlp.status = 1
                    WHERE pro.status IN ('container', 'arrived', 'available') AND pro.conditions NOT IN ('damaged', 'unknown') AND pro.booked=:booked
                    GROUP BY modl.model_name, pro.conditions, pro.sale_type
                    ORDER BY modl.model_name, pro.conditions";

                    $productSql = $db->prepare($productQuery);
                    $productSql->execute(array(':booked' => 'no'));
                    $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
                } else {

                    $productQuery = "SELECT modl.model_id, modl.model_name, pro.conditions, pro.sale_type, pro.status, modlp.sale_price, modlp.min_advance, modlp.max_discount, COUNT(pro.id) as stockQty, 

                    (SELECT COUNT(mem.id) FROM members as mem 
                    LEFT JOIN member_products as mempro on mem.id = mempro.member_id 
                    WHERE mempro.member_product_id IS NULL AND mem.model_id = pro.model_id  AND mem.conditions = pro.conditions AND mem.sale_type = pro.sale_type AND mem.status NOT IN ('refunded', 'awaiting_refund', 'cancel')) as soldQty,
                                        
                    (COUNT(pro.id) - (SELECT COUNT(mem.id) FROM members as mem 
                    LEFT JOIN member_products as mempro on mem.id = mempro.member_id 
                    WHERE mempro.member_product_id IS NULL AND mem.model_id = pro.model_id  AND mem.conditions = pro.conditions AND mem.sale_type = pro.sale_type AND mem.status NOT IN ('refunded', 'awaiting_refund', 'cancel'))) as availableQty
                    
                    FROM products as pro 
                    JOIN models as modl on pro.model_id = modl.model_id 
                    JOIN model_prices as modlp on modl.model_id = modlp.model_id && modlp.status = 1
                    WHERE pro.status IN ('container', 'arrived', 'available') AND pro.conditions NOT IN ('damaged', 'unknown') AND pro.booked=:booked AND pro.agent_id=:f_location
                    GROUP BY modl.model_name, pro.conditions, pro.sale_type
                    ORDER BY modl.model_name, pro.conditions";

                    $productSql = $db->prepare($productQuery);
                    $productSql->execute(array(':booked' => 'no', ':f_location' => $f_location));
                    $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
                }

                foreach ($productRows as $productRows) {
                    echo "<tr>";

                    if ($productRows['conditions'] == 'used') {
                        if ($productRows['sale_type'] == 'fullcash') {
                            echo "<td style='text-transform: uppercase;'><a class='payments' href='" . $siteurl . "api.php?type=viewModelProduct&id=" . $productRows['model_id'] . "&filter1=" . $productRows['conditions'] . "'>" . $productRows['model_name'] . "</a> &nbsp;&nbsp;&nbsp;&nbsp;                            
                            <div style='float: right;'>
                            <span class='radius label' style='color:white; background-color: blue;'>{$productRows['sale_type']}</span> | 
                            <span class='radius label' style='color:white; background-color: red;'>USED</span>                               
                            </div>                               
                            </td>";
                        } else {
                            echo "<td style='text-transform: uppercase;'><a class='payments' href='" . $siteurl . "api.php?type=viewModelProduct&id=" . $productRows['model_id'] . "&filter1=" . $productRows['conditions'] . "'>" . $productRows['model_name'] . "</a> &nbsp;&nbsp;&nbsp;&nbsp;
                            <div style='float: right;'>
                            <span class='radius label' style='color:white; background-color: orange;'>{$productRows['sale_type']}</span> | 
                            <span class='radius label' style='color:white; background-color: red;'>USED</span>                             
                            </div>                               
                            </td>";
                        }
                    } else {
                        if ($productRows['sale_type'] == 'fullcash') {

                            echo "<td style='text-transform: uppercase;'><a class='payments' href='" . $siteurl . "api.php?type=viewModelProduct&id=" . $productRows['model_id'] . "&filter1=" . $productRows['conditions'] . "'>" . $productRows['model_name'] . "</a> &nbsp;&nbsp;&nbsp;&nbsp;  
                            <div style='float: right;'>
                            <span class='radius label' style='color:white; background-color: blue;'>{$productRows['sale_type']}</span> | 
                            <span class='radius label' style='color:white; background-color: green;'>NEW</span>
                            </div>                               
                            </td>";
                        } else {
                            echo "<td style='text-transform: uppercase;'><a class='payments' href='" . $siteurl . "api.php?type=viewModelProduct&id=" . $productRows['model_id'] . "&filter1=" . $productRows['conditions'] . "'>" . $productRows['model_name'] . "</a> &nbsp;&nbsp;&nbsp;&nbsp;  
                            <div style='float: right;'>
                            <span class='radius label' style='color:white; background-color: orange;'>{$productRows['sale_type']}</span> | 
                            <span class='radius label' style='color:white; background-color: green;'>NEW</span>
                            </div>                               
                            </td>";
                        }
                    }

                    echo "<td style='text-align: right;'>" . number_format($productRows['sale_price'], 2) . "</td>";
                    echo "<td style='text-align: right;'>" . number_format($productRows['max_discount'], 2) . "</td>";
                    echo "<td style='text-align: right;'>" . number_format($productRows['min_advance'], 2) . "</td>";

                    echo "<td style='color: blue; font-weight: bold; text-align: right;'>" . $productRows['stockQty'] . "</td>";
                    echo "<td style='color: red; font-weight: bold; text-align: right;'>" . $productRows['soldQty']  . "</td>";
                    echo "<td style='color: green; font-weight: bold; text-align: right;'>" . $productRows['availableQty'] . "</td>";

                    echo "<td style='text-align: right;'>";
                    if ($productRows['availableQty'] > 0) {
                        if ($productRows['conditions'] == 'used') {

                            if ($productRows['sale_type'] == 'fullcash') {
                                echo "<a class='radius label' style='color:white; background-color: green;' title='Full-Cash' href='" . $siteurl . "normal-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>NORMAL FULL-CASH</a>
                                <a class='radius label' style='color:white; background-color: navy;' title='Free Of Charge' href='" . $siteurl . "foc-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>FOC</a>
                                <a class='radius label' style='color:white; background-color: tomato;' title='Temporay Release' href='" . $siteurl . "tr-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>TR</a>";
                            } else {
                                echo "<a class='radius label' style='color:white; background-color: blue;' title='Ijara' href='" . $siteurl . "normal-ijara-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>NORMAL IJARA</a>";
                            }
                        } else {

                            if ($productRows['sale_type'] == 'fullcash') {
                                echo "<a class='radius label' style='color:white; background-color: green;' title='Full-Cash' href='" . $siteurl . "normal-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>FULL-CASH</a>  
                                    <a class='radius label' style='color:white; background-color: purple;' title='Corporate' href='" . $siteurl . "corporate-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>CORPORATE FULL-CASH</a>
                                    <a class='radius label' style='color:white; background-color: deeppink;' title='Exchange Cycle' href='" . $siteurl . "exchange-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>EXCHANGE</a>
                                    <a class='radius label' style='color:white; background-color: navy;' title='Free Of Charge' href='" . $siteurl . "foc-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>FOC</a>
                                    <a class='radius label' style='color:white; background-color: tomato;' title='Temporay Release' href='" . $siteurl . "tr-cash-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>TR";
                            } else {
                                echo "<a class='radius label' style='color:white; background-color: blue;' href='" . $siteurl . "normal-ijara-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>NORMAL IJARA</a>
                                <a class='radius label' style='color:white; background-color: purple;' title='Corporate' href='" . $siteurl . "corporate-ijara-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>CORPORATE IJARA</a>
                                <a class='radius label' style='color:white; background-color: deeppink;' title='Exchange Cycle' href='" . $siteurl . "exchange-ijara-sales/" . $productRows['model_id'] . "/" . $productRows['conditions']  . "'>EXCHANGE IJARA</a>";
                            }
                        }
                    }
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    <?php
    }
    ?>
</div>

<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.colorbox-min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/search.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/table.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.js"></script>

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.12.1/datatables.min.css" />
<link rel="stylesheet" type="text/css" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css" />
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.12.1/css/dataTables.jqueryui.min.css" />

<script type="text/javascript">
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }

    $(document).ready(function() {
        $('#example').DataTable({
            responsive: true,
            searching: true,
            ordering: false,
            scrollX: false,
            lengthChange: false,
            lengthMenu: [
                [-1],
                ['All'],
            ]
        });
    });

    $("a.payments").colorbox({
        onComplete: function() {}
    });
</script>