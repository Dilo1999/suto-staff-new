<?php
if (!defined('direct')) {
    die('Sorry');
}
require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

?>
<div class="row">
    <h3>Bulk Upload Models:</h3>
    <?php
    if (isset($_POST["import"])) {

        // Allowed mime types 
        $excelMimes = array('text/xls', 'text/xlsx', 'application/excel', 'application/vnd.msexcel', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Validate whether selected file is a Excel file 
        if (!empty($_FILES['excel']['name']) && in_array($_FILES['excel']['type'], $excelMimes)) {

            if (is_uploaded_file($_FILES['excel']['tmp_name'])) {
                $uploadedCount = 0;
                $reader = new Xlsx();
                $spreadsheet = $reader->load($_FILES['excel']['tmp_name']);
                $worksheet = $spreadsheet->getActiveSheet();
                $worksheet_arr = $worksheet->toArray();

                // Remove header row 
                unset($worksheet_arr[0]);

                foreach ($worksheet_arr as $row) {

                    $model_name = $row[0];
                    $built_year = $row[1];
                    $color = $row[2];
                    $sale_price = $row[3];
                    $max_discount = $row[4];
                    $min_advance = $row[5];

                    $checkModelQuery = "SELECT * FROM models WHERE model_name=:model_name AND built_year=:built_year AND color=:color LIMIT 1";
                    $checkModelSql = $db->prepare($checkModelQuery);
                    $checkModelSql->execute(array(':model_name' => $model_name, ':built_year' => $built_year, ':color' => $color));
                    if ($checkModelSql->rowCount() > 1) {
                        echo "<div class='large-12 columns info-box'><span>{$model_name}|{$built_year}|{$color} model already exist...!</span></div>";
                    } else {
                        try {
                            $model_name = "{$model_name} | {$built_year} | {$color}";
                            $enterModelQuery = "INSERT INTO models(model_name, built_year, sale_price, min_advance, max_discount, color)
                            VALUES(:model_name, :built_year, :sale_price, :min_advance, :max_discount, :color)";

                            $enterModelSql = $db->prepare($enterModelQuery);
                            $enterModelSql->execute(array(
                                ':model_name' => strtoupper($model_name),
                                ':built_year' => $built_year,
                                ':sale_price' => $sale_price,
                                ':min_advance' => $min_advance,
                                ':max_discount' => $max_discount,
                                ':color' => strtoupper($color)
                            ));
                        } catch (PDOException $e) {
                            echo "<div class='large-12 columns info-box'><span>{$e}</span></div>";
                        }
                    }
                }

                echo "<div class='large-12 columns success-box'><span>Models uploaded successfully</span></div>";
                echo "<script>window.history.go(-2);</script>";
            } else {
                echo "<div class='large-12 columns info-box'><span>is_uploaded_file error, Please contact Administrator</span></div>";
            }
        } else {
            echo "<div class='large-12 columns info-box'><span>wrong file type, Please contact Administrator</span></div>";
        }
    }
    ?>
    <form method="post" enctype="multipart/form-data" onsubmit="return validateForm();">
        <div class='large-12 columns' id="info-box"></div>

        <div class="large-12 panel columns">
            <input type="file" name="excel" id="excel" class="form-control" placeholder="Excel Spreadsheet" aria-label="Excel Spreadsheet" aria-describedby="button-addon2">

            <div class="alert-box info radius">Uploaded By: <?php echo $_SESSION['staffname']; ?></div>
            <div class="alert-box alert"> I <?php echo $_SESSION['staffname']; ?>,
                certify that the above information is true and correct</div>
            <button type="submit" name="import" id="import" class="button highlight radius">Import</button>
        </div>
    </form>
</div>

<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
<script type="text/javascript" src="<?php echo $siteurl; ?>javascripts/jquery.simple-dtpicker.js"></script>
<script type="text/javascript">
    function validateForm() {
        var excel = $("#excel").val();
        if (excel == '') {
            $("#info-box").empty().addClass("info-box").html("<span>Please select file to upload...!</span>");
            return false;
        } else {
            return true;
        }
    }
</script>