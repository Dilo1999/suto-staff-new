<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Add Models To Promotion:</h3>
    <?php

    if (isset($_GET['id'])) {
        $promoQuery = "SELECT * FROM promotions WHERE promotion_id=:promotion_id LIMIT 1";
        $promoSql = $db->prepare($promoQuery);
        $promoSql->execute(array(':promotion_id' => $_GET['id']));
        $promoCount = $promoSql->rowCount();

        if ($promoCount == 0) {
            echo "<div class='large-12 columns info-box'><span>Promotion Not Found</div>";
        } else {

            $promoRows = $promoSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($promoRows as $promoRows) {

                if (isset($_POST['submit'])) {
                    $model_id = $_POST['model_id'];
                    $model_name = $_POST['model_name'];
                    $promotion_id = $_POST['promotion_id'];

                    $checkQuery = "SELECT * FROM promotion_products WHERE model_id=:model_id AND promotion_id=:promotion_id";
                    $checkSql = $db->prepare($checkQuery);
                    $checkSql->execute(array(':model_id' => $model_id, ':promotion_id' => $promotion_id));
                    $checkCount = $checkSql->rowCount();
                    if ($checkCount == 1) {
                        echo "<div class='large-12 columns info-box'><span>Model {$model_name} already exist...!</span></div>";
                    } else {

                        try {

                            $enterModelQuery = "INSERT INTO promotion_products(model_id, promotion_id) VALUES(:model_id, :promotion_id)";
                            $enterModelSql = $db->prepare($enterModelQuery);
                            $enterModelSql->execute(array(
                                ':model_id' => $model_id,
                                ':promotion_id' => $promotion_id
                            ));

                            echo "<div class='large-12 columns success-box'><span>{$model_name} added to promotion successfully</span></div>";
                            echo "<script>window.history.go(-2);</script>";
                        } catch (PDOException $e) {
                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                        }
                    }
                }
    ?>

                <fieldset class="large-12 panel columns">
                    <span>Promo : <b><?php echo $promoRows['name']; ?></b></span><br>
                    <span>Code : <b><?php echo $promoRows['promo_code']; ?></b></span><br>
                    <span>Type : <b><?php echo $promoRows['type']; ?></b></span><br>
                    <span>Start Date : <b><?php echo $promoRows['start_date']; ?></b></span><br>
                    <span>End Date : <b><?php echo $promoRows['end_date']; ?></b></span><br>
                </fieldset>
                <hr>

                <form method="post" onsubmit="return validateForm();">
                    <input type="hidden" name="promotion_id" id="promotion_id" value="<?php echo $promoRows['promotion_id'] ?>">
                    <input type="hidden" name="model_name" id="model_name">
                    <div class='large-12 columns' id="info-box"></div>


                    <div class="large-12 panel columns">
                        <label for="">Model:</label>
                        <select name="model_id" id="model_id">
                            <option value="">Select</option>
                            <?php
                            $modelQuery = "SELECT * FROM models ORDER BY model_name ASC";
                            $modelSql = $db->prepare($modelQuery);
                            $modelSql->execute();
                            $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($modelRows as $modelRows) {
                                echo "<option value='" . $modelRows['model_id'] . "'>{$modelRows['model_name']}</option>";
                            }
                            ?>
                        </select>
                        <br>
                    </div>

                    <div class="large-12 panel columns">
                        <div class="alert-box info radius">Entered By: <?php echo $_SESSION['staffname']; ?></div>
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

<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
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
                    $("#model_name").val(mod.model_name);
                });
            }
        });
    });

    function validateForm() {
        var model_id = $("#model_id").val();
        if (model_id == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select model...!</span>");
            $("#model_id").focus();
            return false;
        } else {
            return true;
        }
    }
</script>