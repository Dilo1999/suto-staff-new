<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Remove Model From Promotion:</h3>
    <?php
    if (isset($_GET['id'])) {

        $promoModelQuery = "SELECT prpro.*, modl.model_name, modl.built_year, modl.color
        FROM promotion_products as prpro
        LEFT JOIN models as modl on modl.model_id=prpro.model_id
        WHERE prpro.promo_product_id=:promo_product_id 
        LIMIT 1";

        $promoModelSql = $db->prepare($promoModelQuery);
        $promoModelSql->execute(array(':promo_product_id' => $_GET['id']));
        $promoModelCount = $promoModelSql->rowCount();

        if ($promoModelCount == 0) {
            echo "<div class='alert-box alert'>Product Not Found</div>";
        } else {

            if (isset($_POST['submit'])) {
                try {

                    $sql = $db->prepare("DELETE FROM promotion_products WHERE promo_product_id=:promo_product_id");
                    $sql->execute(array(':promo_product_id' => $_GET['id']));

                    echo "<div class='large-12 columns success-box'><span>Deleted successfully</span></div>";
                    echo "<script>window.history.go(-2);</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }

            $promoModelRows = $promoModelSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($promoModelRows as $promoModelRows) {
    ?>
                <form name="myForm" action="" method="post">

                    <fieldset class="large-12 panel columns">
                        <tr>
                            <td>Model : <?php echo $promoModelRows['model_name']; ?></td><br>
                            <td>Built Year : <?php echo $promoModelRows['built_year'] ?></td><br>
                            <td>Color : <?php echo $promoModelRows['color'] ?></td>
                        </tr>
                    </fieldset>

                    <div class="large-12 panel columns">
                        <div class="alert-box info radius">Removed By: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>,
                            certify that the above information is true and correct</div>
                        <button type="submit" name="submit" class="button highlight radius">Submit</button>
                    </div>
                </form>
    <?php
            }
        }
    }
    ?>
</div>