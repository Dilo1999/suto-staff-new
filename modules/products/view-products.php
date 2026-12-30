<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="large-12 columns">
    <h4>MANAGE PRODUCTS</h4>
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

        <div class="large-2 columns">
            <label for="">Status:</label>
            <select name="f_status" id="f_status">
                <option value="draft">Draft</option>
                <option value="container">Container</option>
                <option value="arrived">Arrived</option>
                <option value="cleared">Cleared</option>
                <option value="available" selected>Available</option>
                <option value="booked">Booked</option>
                <option value="sold">Sold</option>
                <option value="damaged">Damaged</option>
                <option value="unknown">Unknown</option>
            </select>
        </div>

        <button type="submit" name="btnFilterForm" class="button success tiny" style="margin-top: 21px;">Find</button>
        <hr>
    </form>

    <?php
    if (isset($_POST['btnFilterForm'])) {
    ?>
        <table id="example" class="display nowrap" style="width:100%;">
            <thead>
                <tr>
                    <td>Location:</td>
                    <td>Model:</td>
                    <td>Engine #:</td>
                    <td>Frame #:</td>
                    <td>Status:</td>
                    <td>Condition:</td>
                    <td>Reg #:</td>        
                    <td>Type:</td>
                    <td>Remarks:</td>
                    <td style="text-align:right;">Sale Price:</td>
                    <td style="text-align:right;">Max. Discount:</td>
                    <td style="text-align:right;">Min. Advance:</td>
                    <td style="text-align:right;">
                        <a class="radius success label" style="color:white" href="<?php echo $siteurl; ?>add-product">Add Product</a>
                    </td>
                </tr>
            </thead>
            <tbody>
                <?php
                $productRows = [];

                if ($_POST['f_location'] == 'all') {

                    $productQuery = "SELECT loc.name as proLocation, pro.id as product_id, pro.name, pro.engine_no, pro.frame_no, pro.status, pro.conditions, pro.sale_type, pro.registration_number, pro.remarks, pro.sale_price, pro.min_advance, pro.max_discount
                    FROM products as pro
                    JOIN models as modl on pro.model_id = modl.model_id
                    JOIN locations as loc on pro.agent_id = loc.id
                    WHERE pro.status=:f_status
                    ORDER BY loc.name, modl.model_id";

                    $productSql = $db->prepare($productQuery);
                    $productSql->execute(array(':f_status' => $_POST['f_status']));
                    $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
                } else {

                    $productQuery = "SELECT loc.name as proLocation, pro.id as product_id, pro.name, pro.engine_no, pro.frame_no, pro.status, pro.conditions, pro.sale_type, pro.registration_number, pro.remarks, pro.sale_price, pro.min_advance, pro.max_discount
                    FROM products as pro
                    JOIN models as modl on pro.model_id = modl.model_id
                    JOIN locations as loc on pro.agent_id = loc.id
                    WHERE pro.status=:f_status AND pro.agent_id=:f_location
                    ORDER BY loc.name, modl.model_id";

                    $productSql = $db->prepare($productQuery);
                    $productSql->execute(array(':f_status' => $_POST['f_status'], ':f_location' => $_POST['f_location']));
                    $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);
                }

                foreach ($productRows as $productRows) {
                    echo "<tr>";
                    echo "<td>" . $productRows['proLocation'] . "</td>";
                    echo "<td style='color: blue; font-weight: bold;'>{$productRows['name']}</td>";
                    echo "<td>" . $productRows['engine_no'] . "</td>";
                    echo "<td>" . $productRows['frame_no'] . "</td>";

                    if ($productRows['status'] == 'available') {
                        echo "<td><span class='radius success label' style='text-transform: uppercase;'>available</span></td>";
                    } else if ($productRows['status'] == 'booked') {
                        echo "<td><span class='radius blue label' style='text-transform: uppercase;'>booked</span></td>";
                    } else if ($productRows['status'] == 'sold') {
                        echo "<td><span class='radius purple label' style='text-transform: uppercase;'>sold</span></td>";
                    } else if ($productRows['status'] == 'damaged') {
                        echo "<td><span class='radius alert label' style='text-transform: uppercase;'>damaged</span></td>";
                    } else if ($productRows['status'] == 'draft') {
                        echo "<td><span class='radius black label' style='text-transform: uppercase;'>draft</span></td>";
                    } else if ($productRows['status'] == 'container') {
                        echo "<td><span class='radius black label' style='text-transform: uppercase;'>container</span></td>";
                    } else if ($productRows['status'] == 'arrived') {
                        echo "<td><span class='radius black label' style='text-transform: uppercase;'>arrived</span></td>";
                    } else if ($productRows['status'] == 'cleared') {
                        echo "<td><span class='radius black label' style='text-transform: uppercase;'>cleared</span></td>";
                    } else {
                        echo "<td><span class='radius alert label' style='text-transform: uppercase;'>Unknown</span></td>";
                    }

                    if ($productRows['conditions'] == 'new') {
                        echo "<td><span class='radius success label'>NEW</span></td>";
                    } else if ($productRows['conditions'] == 'used') {
                        echo "<td><span class='radius warning label'>USED</span></td>";
                    } else if ($productRows['conditions'] == 'damaged') {
                        echo "<td><span class='radius alert label'>DAMAGED</span></td>";
                    } else {
                        echo "<td><span class='radius alert label'>Unknown</span></td>";
                    }

                    echo "<td>" . $productRows['registration_number'] . "</td>";                   

                    if ($productRows['sale_type'] == 'fullcash') {
                        echo "<td><span class='radius success label'>FULL-CASH</span></td>";
                    } else {
                        echo "<td><span class='radius warning label'>INSTALLMENT</span></td>";
                    }

                    echo "<td>" . $productRows['remarks'] . "</td>";
                    echo "<td style='text-align:right;'>" . $productRows['sale_price'] . "</td>";
                    echo "<td style='text-align:right;'>" . $productRows['max_discount'] . "</td>";
                    echo "<td style='text-align:right;'>" . $productRows['min_advance'] . "</td>";
                    

                    if ($productRows['status'] == 'available') {
                        echo "<td style='text-align:right;'>
                            <a class='radius label' style='color:white; background-color: blue;' href='" . $siteurl . "edit-product/" . $productRows['product_id'] . "'>Edit</a>
                            <a class='radius label' style='color:white; background-color: red;' href='" . $siteurl . "delete-product/" . $productRows['product_id'] . "'>Delete</a>
                            </td>";
                    } else {
                        echo "<td style='text-align:right;'>
                            <a class='radius label' style='color:white; background-color: blue;' href='" . $siteurl . "edit-product/" . $productRows['product_id'] . "'>Edit</a>
                            </td>";
                    }
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    <?php
    }
    ?>
</div>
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
            order: [
                [1, 'asc']
            ],
            lengthMenu: [
                [50, 100, 250, 500, -1],
                [50, 100, 250, 500, 'All'],
            ]
        });

        $('#registration_number').mask('AA0A-A0000');

        $('#sale_price').mask("###0.00", {
            reverse: true
        });
        $('#max_discount').mask("###0.00", {
            reverse: true
        });
        $('#min_advance').mask("###0.00", {
            reverse: true
        });
    });

    $("a.payments").colorbox({
        onComplete: function() {

        }
    });

    $('#model_id').on('change', function() {
        var model_id = this.options[this.selectedIndex].value;
        var url = "<?php echo $siteurl; ?>apifuntions.php?type=getModelById&id=" + model_id + "";
        $.ajax({
            type: "GET",
            url: url,
            data: $(this).serialize(),
            success: function(response) {
                var result = JSON.parse(response);
                $.each(result, function(i, mod) {
                    $("#sale_price").val(mod.sale_price);
                    $("#max_discount").val(mod.max_discount);
                    $("#min_advance").val(mod.min_advance);
                    $("#built_year").val(mod.built_year);
                    $("#color").val(mod.color);
                });
            }
        });
    });

    function validateFilter(event) {
        event.preventDefault();
    }
</script>