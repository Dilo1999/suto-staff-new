<?php
if (!defined('direct')) {
    die('Sorry');
}
?>
<div class="row">
    <h3>Edit Model:</h3>
    <?php
    if (isset($_GET['id'])) {
        $modelQuery = "SELECT * FROM models WHERE model_id=:model_id LIMIT 1";
        $modelSql = $db->prepare($modelQuery);
        $modelSql->execute(array(':model_id' => $_GET['id']));
        $modelCount = $modelSql->rowCount();

        if ($modelCount == 0) {
            echo "<div class='alert-box alert'>Model Not Found</div>";
        } else {
            if (isset($_POST['submit'])) {

                $model_name = $_POST['model_name'];
                $built_year = $_POST['built_year'];
                $color = $_POST['color'];

                try {
                    $sql = $db->prepare("UPDATE models SET model_name=:model_name, built_year=:built_year, color=:color WHERE model_id=:model_id LIMIT 1");

                    $sql->execute(array(
                        ':model_name' => $model_name,
                        ':built_year' => $built_year,
                        ':color' => $color,
                        ':model_id' => $_GET['id']
                    ));

                    echo "<div class='alert-box success'>Promotion Edited</div>";
                    echo "<script>window.history.go(-2);</script>";
                } catch (PDOException $e) {
                    echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                }
            }

            $modelRows = $modelSql->fetchAll(PDO::FETCH_ASSOC);
            foreach ($modelRows as $modelRows) {
    ?>

                <form name="myForm" action="" method="post" onsubmit="return validateForm();">
                    <div class='large-12 columns' id="info-box"></div>

                    <div class="large-12 panel columns">
                        <div class="large-12 columns">
                            <label for="">Name:</label>
                            <input type="text" name="model_name" id="model_name" value="<?php echo $modelRows['model_name']; ?>" />
                        </div>

                        <div class="large-6 columns">
                            <label for="">Year:</label>
                            <input type="text" name="built_year" id="built_year" value="<?php echo $modelRows['built_year']; ?>" />
                        </div>

                        <div class="large-6 columns">
                            <label for="">Color:</label>
                            <input type="text" name="color" id="color" value="<?php echo $modelRows['color']; ?>" />
                        </div>
                    </div>


                    <div class="large-12 panel columns">
                        <div id="info-box"></div>
                        <div class="alert-box info radius">Model created by: <?php echo $_SESSION['staffname']; ?></div>
                        <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>, certify that the above information is true and correct</div>
                        <button type="submit" name="submit" class="button">Submit</button>
                    </div>

                </form>
    <?php
            }
        }
    }
    ?>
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
    $("#model_name").keyup(function() {
        $(this).val($(this).val().toUpperCase());
    });

    function validateForm() {
        var model_name = $("#model_name").val();
        var built_year = $("#built_year").val();
        var color = $("#color").val();

        if (model_name == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter model name...!</span>");
            return false;
        } else if (built_year == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter year...!</span>");
            return false;
        } else if (color == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please enter color...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>