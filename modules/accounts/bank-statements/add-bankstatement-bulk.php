<?php
if (!defined('direct')) {
  die('Sorry');
}

require_once 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;

// Function to convert various date formats to MySQL format (YYYY-MM-DD)
function convertToMySQLDate($dateStr) {
  if (empty($dateStr)) {
    return null;
  }

  // Try different date formats
  $formats = ['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'm/d/Y', 'd-M-Y', 'Y-m-d H:i:s'];

  foreach ($formats as $format) {
    $date = DateTime::createFromFormat($format, $dateStr);
    if ($date && $date->format($format) === $dateStr) {
      return $date->format('Y-m-d');
    }
  }

  // If all else fails, try strtotime
  $timestamp = strtotime($dateStr);
  if ($timestamp !== false) {
    return date('Y-m-d', $timestamp);
  }

  return null;
}
?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="row">
<h3>ADD BANK STATEMENT - BULK:</h3>

<?php if (isset($_POST['import'])) {
  $excelMimes = ['text/xls', 'text/xlsx', 'application/excel', 'application/vnd.msexcel', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

  if (!empty($_FILES['excel']['name']) && in_array($_FILES['excel']['type'], $excelMimes)) {
    if (is_uploaded_file($_FILES['excel']['tmp_name'])) {
      $uploadedCount = 0;
      $errors = [];
      $duplicates = [];

      // Load Excel file
      $reader = new Xlsx();
      $spreadsheet = $reader->load($_FILES['excel']['tmp_name']);
      $worksheet = $spreadsheet->getActiveSheet();
      $worksheet_arr = $worksheet->toArray();

      // Remove header row
      unset($worksheet_arr[0]);

      foreach ($worksheet_arr as $row) {
        $posted_date_raw = trim($row[0]);
        $effective_date_raw = trim($row[1]);
        $reference_number = trim($row[2]);
        $transaction_desc_1_raw = explode(' ', trim($row[3]))[0];
        $transaction_desc_2 = trim($row[4]);
        $credit_amount = trim($row[5]);
        $depositaccount_Name = trim($row[6]);

        // Stop on empty row
        if (empty($posted_date_raw)) {
          break;
        }

        // -----------------------
        // Convert Excel dates
        // -----------------------
        try {
          // Posted Date
          if (is_numeric($posted_date_raw)) {
            $posted_date_final = Date::excelToDateTimeObject($posted_date_raw)->format('Y-m-d');
          } else {
            $posted_date_final = convertToMySQLDate($posted_date_raw);
          }

          // Effective Date
          if (is_numeric($effective_date_raw)) {
            $effective_date_final = Date::excelToDateTimeObject($effective_date_raw)->format('Y-m-d');
          } else {
            $effective_date_final = convertToMySQLDate($effective_date_raw);
          }

          // Transaction Description 1
          if (is_numeric($transaction_desc_1_raw)) {
            $transaction_desc_1_final = Date::excelToDateTimeObject($transaction_desc_1_raw)->format('Y-m-d');
          } else {
            $transaction_desc_1_final = convertToMySQLDate($transaction_desc_1_raw);
          }
        } catch (Exception $e) {
          $errors[] = "Invalid date format for Reference: {$reference_number}";
          continue;
        }

        // -----------------------
        // Check deposit account
        // -----------------------
        $checkDepSql = $db->prepare('SELECT depositaccount_Id FROM deposit_accounts WHERE depositaccount_Name = :name');
        $checkDepSql->execute([':name' => $depositaccount_Name]);
        $depositAccount = $checkDepSql->fetch(PDO::FETCH_OBJ);

        if (!$depositAccount) {
          $errors[] = "Deposit account not found: {$depositaccount_Name} (Ref: {$reference_number})";
          continue;
        }
        $depositaccount_Id = $depositAccount->depositaccount_Id;

        // -----------------------
        // Check duplicates
        // -----------------------
        $checkSql = $db->prepare("SELECT bankstatement_Id
        FROM bank_statements
        WHERE posted_date = :posted_date AND effective_date = :effective_date AND transaction_description_1 = :tdesc1 AND reference_number = :ref");
        $checkSql->execute([
          ':posted_date' => $posted_date_final,
          ':effective_date' => $effective_date_final,
          ':tdesc1' => $transaction_desc_1_final,
          ':ref' => $reference_number,
        ]);

        if ($checkSql->fetch()) {
          $duplicates[] = "Duplicate statement exists (Ref: {$reference_number})";
          continue;
        }

        // -----------------------
        // Insert bank statement
        // -----------------------
        $insertSql = $db->prepare("INSERT INTO bank_statements (
                        posted_date, effective_date, reference_number,
                        transaction_description_1, transaction_description_2,
                        credit_amount, is_verified, verified_remark,
                        created_Date, created_by, depositaccount_Id
                    )
                    VALUES (
                        :posted_date, :effective_date, :reference_number,
                        :tdesc1, :tdesc2,
                        :amount, :is_verified, :verified_remark,
                        :created_date, :created_by, :depositaccount_Id
                    )
                ");

        $insertSql->execute([
          ':posted_date' => $posted_date_final,
          ':effective_date' => $effective_date_final,
          ':reference_number' => $reference_number,
          ':tdesc1' => $transaction_desc_1_final,
          ':tdesc2' => $transaction_desc_2,
          ':amount' => $credit_amount,
          ':is_verified' => 'no',
          ':verified_remark' => null,
          ':created_date' => date('Y-m-d H:i:s'),
          ':created_by' => $_SESSION['staffname'],
          ':depositaccount_Id' => $depositaccount_Id,
        ]);

        $uploadedCount++;
      }

      // -----------------------
      // Show summary with SweetAlert2
      // -----------------------
      $errors_html = '';
      $duplicates_html = '';

      if (!empty($errors)) {
        $errors_html = '<strong>Errors (' . count($errors) . '):</strong><br>' . implode('<br>', $errors);
      }
      if (!empty($duplicates)) {
        $duplicates_html = '<strong>Duplicates (' . count($duplicates) . '):</strong><br>' . implode('<br>', $duplicates);
      }

      $summary_html = "<strong>Uploaded:</strong> {$uploadedCount}<br>";
      if ($errors_html) {
        $summary_html .= "<br>{$errors_html}";
      }
      if ($duplicates_html) {
        $summary_html .= "<br>{$duplicates_html}";
      }

      echo "<script>
            Swal.fire({
                icon: 'info',
                title: 'Upload Summary',
                html: '{$summary_html}',
                width: '600px'
            });
            </script>";
    } else {
      echo "<script>
            Swal.fire({
                icon: 'error',
                title: 'Upload Error',
                text: 'Please contact the administrator.'
            });
            </script>";
    }
  } else {
    echo "<script>
        Swal.fire({
            icon: 'error',
            title: 'Invalid File Type',
            text: 'Please upload a valid Excel file.'
        });
        </script>";
  }
} ?>

<form method="post" enctype="multipart/form-data" onsubmit="return validateForm();">
    <div class='large-12 columns' id="info-box"></div>

    <div class="large-12 panel columns">
        <input type="file" name="excel" id="excel" class="form-control">

        <div class="alert-box info radius">Uploaded By: <?php echo $_SESSION['staffname']; ?></div>
        <div class="alert-box alert">
            I <?php echo $_SESSION['staffname']; ?> certify that the above information is true and correct
        </div>

        <button type="submit" name="import" class="button highlight radius">Import</button>
        <button type="button" onclick="history.go(-1);" class="button highlight radius">Back</button>
    </div>
</form>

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
