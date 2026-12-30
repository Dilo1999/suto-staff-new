<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h4>Delete Promotion:</h4>
    <?php
    if (isset($_GET['id'])) {
        $existQuery = "SELECT * FROM promotions WHERE promotion_id=:promotion_id LIMIT 1";
        $existSql = $db->prepare($existQuery);
        $existSql->execute(array(':promotion_id' => $_GET['id']));
        $existCount = $existSql->rowCount();

        if ($existCount == 0) {
            echo "<div class='alert-box alert'>Promotion Not Found</div>";
        } else {
            if (isset($_POST['submit'])) {
                try {

                    $deletePromo = $db->prepare("DELETE FROM promotions WHERE promotion_id=:promotion_id");
                    $deletePromo->execute(array(':promotion_id' => $_GET['id']));

                    $deletePromoPro = $db->prepare("DELETE FROM promotion_products WHERE promotion_id=:promotion_id");
                    $deletePromoPro->execute(array(':promotion_id' => $_GET['id']));

                    echo "<div class='alert-box succes'>Deleted Successfully</div>";
                    echo "<script>window.history.go(-2);</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }
            $promoRows = $existSql->fetch(PDO::FETCH_OBJ);
    ?>
            <form name="myForm" action="" method="post">

                <div class="rows">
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
                </div>
                <div class="rows">
                    <div class="large-12 panel columns">
                        <label for="">Are your sure you want to delete this promotion ?</label>
                        <hr>
                        <button type="submit" name="submit" class="button alert">Delete</button>
                    </div>
                </div>
            </form>
    <?php

        }
    }
    ?>
</div>