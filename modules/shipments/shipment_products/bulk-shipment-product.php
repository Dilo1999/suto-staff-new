<?php
if (!defined('direct')) {
  die('Sorry');
}
require_once 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
?>
<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="row">
<h3>Bulk Upload Products To Shipment:</h3>

<?php if (isset($_GET['id'])) {
  $shipmentQuery = 'SELECT * FROM shipments WHERE shipment_id=:shipment_id LIMIT 1';
  $shipmentSql = $db->prepare($shipmentQuery);
  $shipmentSql->execute([':shipment_id' => $_GET['id']]);

  if ($shipmentSql->rowCount() == 0) {
    echo "<div class='alert-box alert'>Shipment Not Found</div>";
  } else {

    $shipmentRows = $shipmentSql->fetch(PDO::FETCH_ASSOC);

    if (isset($_POST['import'])) {
      $excelMimes = ['text/xls', 'text/xlsx', 'application/excel', 'application/vnd.msexcel', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

      if (!empty($_FILES['excel']['name']) && in_array($_FILES['excel']['type'], $excelMimes)) {
        if (is_uploaded_file($_FILES['excel']['tmp_name'])) {
          $error_array = [];
          $done_array = [];

          $reader = new Xlsx();
          $spreadsheet = $reader->load($_FILES['excel']['tmp_name']);
          $worksheet = $spreadsheet->getActiveSheet();
          $worksheet_arr = $worksheet->toArray();

          unset($worksheet_arr[0]); // remove header

          foreach ($worksheet_arr as $row) {
            $model = trim($row[0]);
            $engine_no = trim($row[1]);
            $frame_no = trim($row[2]);
            $remarks = trim($row[3]);
            $sale_type = trim($row[4]);

            // ---------- VALIDATION ----------
            if ($model == '') {
              $error_array[] = 'Model cannot be empty';
              continue;
            }
            if ($engine_no == '') {
              $error_array[] = "Engine # {$engine_no} cannot be empty";
              continue;
            }
            if ($frame_no == '') {
              $error_array[] = "Frame # {$frame_no} cannot be empty";
              continue;
            }
            if ($remarks == '') {
              $error_array[] = 'Remarks cannot be empty';
              continue;
            }
            if ($sale_type == '') {
              $error_array[] = 'Sale Type cannot be empty';
              continue;
            }

            // ---------- CHECK MODEL ----------
            $checkModelQuery = "SELECT modl.model_id, modl.color, modl.built_year, modl.model_name,
                                            modlp.status, modlp.sale_price, modlp.min_advance, modlp.max_discount
                                            FROM models AS modl
                                            LEFT JOIN model_prices AS modlp ON modl.model_id = modlp.model_id AND modlp.status = 1
                                            WHERE modl.model_name = :model LIMIT 1";

            $checkModelSql = $db->prepare($checkModelQuery);
            $checkModelSql->execute([':model' => $model]);

            if ($checkModelSql->rowCount() == 0) {
              $error_array[] = "Model not found: {$model}";
              continue;
            }

            $modelRow = $checkModelSql->fetch(PDO::FETCH_ASSOC);

            $model_id = $modelRow['model_id'];
            $model_color = $modelRow['color'];
            $built_year = $modelRow['built_year'];
            $model_name = $modelRow['model_name'];
            $sale_price = $modelRow['sale_price'];
            $min_advance = $modelRow['min_advance'];
            $max_discount = $modelRow['max_discount'];

            // ---------- CHECK IF PRODUCT EXISTS ----------
            $checkProQuery = 'SELECT * FROM products WHERE engine_no=:engine_no OR frame_no=:frame_no';
            $checkProSql = $db->prepare($checkProQuery);
            $checkProSql->execute([':engine_no' => $engine_no, ':frame_no' => $frame_no]);

            if ($checkProSql->rowCount() > 0) {
              $error_array[] = "Cycle Already Exists System: {$model_name} ({$engine_no} - {$frame_no})";
              continue;
            }

            // ---------- INSERT ----------
            try {
              $insertSql = $db->prepare("INSERT INTO products(min_advance, name, color, sale_price, engine_no, frame_no, max_discount, built_year, agent_id, remarks, conditions, status, container_number, model_id, shipment_id, sale_type)
              VALUES(:min_advance, :name, :color, :sale_price, :engine_no, :frame_no, :max_discount, :built_year, :agent_id, :remarks, :conditions, :status, :container_number, :model_id, :shipment_id, :sale_type)");

              $insertSql->execute([
                ':name' => $model_name,
                ':color' => $model_color,
                ':built_year' => $built_year,
                ':engine_no' => $engine_no,
                ':frame_no' => $frame_no,
                ':sale_price' => $sale_price,
                ':min_advance' => $min_advance,
                ':max_discount' => $max_discount,
                ':remarks' => $remarks,
                ':container_number' => $shipmentRows['container_number'],
                ':status' => 'draft',
                ':agent_id' => 15,
                ':conditions' => 'new',
                ':model_id' => $model_id,
                ':shipment_id' => $shipmentRows['shipment_id'],
                ':sale_type' => strtolower($sale_type),
              ]);
              $done_array[] = "Cycle Added to Shipment: {$model_name} ({$engine_no} - {$frame_no}) - {$sale_type}";
            } catch (PDOException $e) {
              $error_array[] = 'Insert Error: ' . $e->getMessage();
            }
          }

          // ---------- FINAL SWEETALERT SUMMARY ----------
          $successCount = count($done_array);
          $errorCount = count($error_array);
          $html = "<strong>Success: {$successCount}</strong><br>";
          if ($successCount > 0) {
            $html .= "<div style='margin-top:8px;color:green'>" . implode('<br>', $done_array) . '</div>';
          }

          $html .= "<br><strong>Errors: {$errorCount}</strong><br>";

          if ($errorCount > 0) {
            $html .= "<div style='margin-top:8px;color:red'>" . implode('<br>', $error_array) . '</div>';
          }

          echo "
                    <script>
                        Swal.fire({
                            icon: 'info',
                            title: 'Upload Summary',
                            html: `$html`,
                            width: '1000px'
                        });
                    </script>
                    ";
        } else {
          echo "<script>Swal.fire('Error','Upload error. Contact admin.','error');</script>";
        }
      } else {
        echo "<script>Swal.fire('Invalid File','Please upload a valid Excel sheet.','error');</script>";
      }
    }
    ?>

<!-- SHIPMENT DETAILS + FORM UNCHANGED -->
<fieldset class="large-12 panel columns">
    <tr>
        <td>Shipment #: <?php echo $shipmentRows['shipment_id']; ?></td><br>
        <td>Shipment Name: <?php echo $shipmentRows['shipment_name']; ?></td><br>
        <td>Date: <?php echo $shipmentRows['date']; ?></td><br>
        <td>Estimated: <?php echo $shipmentRows['estimated_date']; ?></td><br>
        <td>Status: <?php echo $shipmentRows['status']; ?></td><br>
    </tr>
</fieldset>
<hr>

<form method="post" enctype="multipart/form-data" onsubmit="return validateForm();">
    <div class='large-12 columns' id="info-box"></div>

    <div class="large-12 panel columns">
        <input type="file" name="excel" id="excel" class="form-control">

        <div class="alert-box info radius">Uploaded By: <?php echo $_SESSION['staffname']; ?></div>

        <div class="alert-box alert">
            <input type="radio" id="vow"> I <?php echo $_SESSION['staffname']; ?> certify that the above information is true and correct
        </div>

        <button type="submit" name="import" class="button highlight radius">Import</button>
        <button type="button" onclick="history.go(-2)" class="button highlight radius">Back</button>
    </div>
</form>

<?php
  }
} ?>
</div>

<script>
function validateForm() {
    if ($("#excel").val() === '') {
        Swal.fire({
            icon: 'error',
            title: 'File Not Selected',
            text: 'Please select a file to upload.'
        });
        return false;
    }
    return true;
}
</script>
