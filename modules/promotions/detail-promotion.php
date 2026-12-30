<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h4>Promotion Details:</h4>
    <?php
    if (isset($_GET['id'])) {
        $promoQuery = "SELECT * FROM promotions WHERE promotion_id=:id LIMIT 1";
        $promoSql = $db->prepare($promoQuery);
        $promoSql->execute(array(':id' => $_GET['id']));
        $promoCount = $promoSql->rowCount();

        if ($promoCount == 0) {
            echo "<div class='alert-box alert'>Promotion Not Found</div>";
        } else {

            $promoRows = $promoSql->fetch(PDO::FETCH_OBJ);
    ?>

            <fieldset class="large-12 panel columns">
                <div class="large-6 columns" style="text-transform: capitalize;">
                    <tr>
                        <td>Promo : <?php echo $promoRows->name ?></td><br>
                        <td>Code : <?php echo $promoRows->promo_code ?></td><br>
                        <td>Type : <?php echo $promoRows->type ?></td><br>
                        <?php
                        if ($promoRows->type == 'both') {
                            echo "<td>Discount : " . $promoRows->discount . " | Advance : " . $promoRows->advance . "</td><br>";
                        } else if ($promoRows->type == 'discount') {
                            echo "<td>Discount : " . $promoRows->discount . "</td<br>";
                        } else {
                            echo "<td>Advance : " . $promoRows->advance . "</td><br>";
                        }
                        ?>
                    </tr>
                </div>
                <div class="large-6 columns" style="text-transform: capitalize;">
                    <tr>
                        <td>Created Date : <?php echo $promoRows->created_date ?></td><br>
                        <td>Created By : <?php echo $promoRows->created_by ?></td><br>
                        <td>Start Date : <?php echo $promoRows->start_date ?></td><br>
                        <td>End Date : <?php echo $promoRows->end_date ?></td><br>
                    </tr>
                </div>
            </fieldset>
            <hr>

            <table id="example" class="display nowrap" style="width:100%;">
                <thead>
                    <tr>
                        <td>MODELS UNDER THIS PROMOTION:</td>
                        <td style='text-align: right;'>
                            <?php echo "<a href='" . $siteurl . "add-promotion-model/" . $_GET['id'] . "' class='label radius success'>Add Model</a>" ?>
                        </td>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $promoModelQuery = "SELECT prpro.*, modl.model_name, modl.built_year, modl.color
                    FROM promotion_products as prpro
                    LEFT JOIN models as modl on modl.model_id=prpro.model_id
                    WHERE prpro.promotion_id=:promotion_id 
                    ORDER BY modl.model_name";

                    $promoModelSql = $db->prepare($promoModelQuery);
                    $promoModelSql->execute(array(':promotion_id' => $_GET['id']));
                    $promoModelRows = $promoModelSql->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($promoModelRows as $promoModelRows) {
                        echo "<tr>";
                        echo "<td>{$promoModelRows['model_name']} | {$promoModelRows['built_year']} | {$promoModelRows['color']}</td>";
                        echo "<td style='text-align: right;'>                        
                        <a class='radius alert label' href='" . $siteurl . "delete-promotion-model/" . $promoModelRows['promo_product_id'] . "'>Delete</a>                        
                        </td>";
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>

    <?php
        }
    }
    ?>
</div>