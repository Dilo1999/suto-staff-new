<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Remove Products From Shipment:</h3>
    <?php
    if (isset($_GET['id'])  && isset($_GET['action'])) {

        $prodQuery = "SELECT * FROM products WHERE shipment_id=:shipment_id AND id=:product_id LIMIT 1";
        $prodSql = $db->prepare($prodQuery);
        $prodSql->execute(array(':shipment_id' => $_GET['id'], ':product_id' => $_GET['action'],));
        $prodCount = $prodSql->rowCount();
        if ($proCount == 0) {
            echo "<div class='alert-box alert'>Product Not Found</div>";
        } else {

            if (isset($_POST['submit'])) {
                try {

                    $sql = $db->prepare("DELETE FROM products WHERE shipment_id=:shipment_id AND id=:product_id");
                    $sql->execute(array(':shipment_id' => $_GET['id'], ':product_id' => $_GET['action'],));

                    echo "<div class='alert-box succes'>Deleted Successfully</div>";
                    echo "<script>window.history.go(-2);</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }
    ?>

            <form name="myForm" action="" method="post">

                <div class="large-12 panel columns">
                    <?php
                    $productQuery = "SELECT * FROM products WHERE id=:product_id LIMIT 1";
                    $productSql = $db->prepare($productQuery);
                    $productSql->execute(array(':product_id' => $_GET['id']));
                    $productRows = $productSql->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($productRows as $productRows) {
                        echo "Model : " . $productRows['name'] . "<br><br>";
                        echo "Engine # : " . $productRows['engine_no'] . "<br><br>";
                        echo "Frame # : " . $productRows['frame_no'] . "<br><br>";
                        echo "Color : " . $productRows['color'] . "<br><br>";
                    }
                    ?>
                </div>

                <div class="large-12 panel columns">
                    <label for="">Are your sure you want to delete this product ?</label>
                    <hr>
                    <button type="submit" name="submit" class="button alert">Delete</button>
                </div>

            </form>
    <?php

        }
    }
    ?>
</div>