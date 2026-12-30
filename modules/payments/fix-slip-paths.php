<?php
if (!defined('direct')) {
  die('Sorry');
}
?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="row">
  <h3>AUTO-FIX: Payment Slip File Paths</h3>

  <?php
  if (isset($_POST['fix_paths'])) {
    try {
      // Get all payments with slip uploads
      $slipQuery = "SELECT id, user, referenceNumber, referenceDate, referencePath, isSlipUploaded, payment_date
      FROM payment_master
      WHERE isSlipUploaded = 'yes' AND referencePath IS NOT NULL AND referencePath != ''";

      $slipSql = $db->prepare($slipQuery);
      $slipSql->execute();
      $slipRows = $slipSql->fetchAll(PDO::FETCH_ASSOC);

      $totalChecked = 0;
      $totalFixed = 0;
      $fixedRecords = [];

      foreach ($slipRows as $row) {
        $totalChecked++;
        $dbPath = $row['referencePath'];

        // Skip if file already exists at the stored path
        if (file_exists($destination . $dbPath)) {
          continue;
        }

        // Try to find the file in different locations
        $pathsToTry = [
          str_replace('./', '', $dbPath),  // Remove leading ./
          'uploads/slip_upload/' . basename($dbPath),  // Direct in slip_upload folder
        ];

        // Extract date from record to check month folder
        $paymentDate = $row['referenceDate'] ?? $row['payment_date'];
        if ($paymentDate && $paymentDate != '0000-00-00 00:00:00') {
          $monthFolder = date('Y-F', strtotime($paymentDate));
          $pathsToTry[] = 'uploads/slip_upload/' . $monthFolder . '/' . basename($dbPath);

          // Also try different month folders (in case date is wrong)
          $possibleFolders = glob($destination . 'uploads/slip_upload/*', GLOB_ONLYDIR);
          foreach ($possibleFolders as $folder) {
            $folderName = basename($folder);
            $pathsToTry[] = 'uploads/slip_upload/' . $folderName . '/' . basename($dbPath);
          }
        }

        $fileFound = false;
        $actualPath = null;

        foreach ($pathsToTry as $testPath) {
          $fullPath = $destination . $testPath;
          if (file_exists($fullPath)) {
            $fileFound = true;
            $actualPath = $testPath;
            break;
          }
        }

        if ($fileFound && $actualPath != $dbPath) {
          // Update database with correct path
          $updateQuery = "UPDATE payment_master SET referencePath = :referencePath WHERE id = :id LIMIT 1";
          $updateSql = $db->prepare($updateQuery);
          $updateSql->execute([
            ':referencePath' => $actualPath,
            ':id' => $row['id']
          ]);

          $totalFixed++;
          $fixedRecords[] = [
            'id' => $row['id'],
            'customer' => 'CUS-' . sprintf('%06d', $row['user']),
            'old_path' => $dbPath,
            'new_path' => $actualPath
          ];
        }
      }

      echo "<script>
        Swal.fire({
          icon: 'success',
          title: 'Paths Fixed!',
          html: '<strong>{$totalFixed}</strong> out of <strong>{$totalChecked}</strong> slip paths were automatically fixed.',
          confirmButtonText: 'View Details'
        });
      </script>";

      if ($totalFixed > 0) {
        echo "<div class='large-12 panel columns' style='background: #d4edda;'>";
        echo "<h4>✅ Fixed Records ({$totalFixed}):</h4>";
        echo "<table style='width: 100%; border: 1px solid #ddd;'>";
        echo "<thead>";
        echo "<tr style='background: #c3e6cb;'>";
        echo "<th>Receipt ID</th>";
        echo "<th>Customer</th>";
        echo "<th>Old Path</th>";
        echo "<th>New Path</th>";
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";

        foreach ($fixedRecords as $record) {
          echo "<tr>";
          echo "<td>R-{$record['id']}</td>";
          echo "<td>{$record['customer']}</td>";
          echo "<td style='font-size: 11px; color: red;'>{$record['old_path']}</td>";
          echo "<td style='font-size: 11px; color: green;'>{$record['new_path']}</td>";
          echo "</tr>";
        }

        echo "</tbody>";
        echo "</table>";
        echo "</div>";
      }

      if ($totalFixed == 0) {
        echo "<div class='alert-box info'>No paths needed fixing. All slips are already correctly linked!</div>";
      }

    } catch (PDOException $e) {
      echo "<script>
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: '" . addslashes($e->getMessage()) . "',
          confirmButtonText: 'OK'
        });
      </script>";
    }
  } else {
    // Show preview before fixing
    try {
      $slipQuery = "SELECT id, user, referenceNumber, referenceDate, referencePath, isSlipUploaded, payment_date
      FROM payment_master
      WHERE isSlipUploaded = 'yes' AND referencePath IS NOT NULL AND referencePath != ''";

      $slipSql = $db->prepare($slipQuery);
      $slipSql->execute();
      $slipRows = $slipSql->fetchAll(PDO::FETCH_ASSOC);

      $totalToFix = 0;
      $previewRecords = [];

      foreach ($slipRows as $row) {
        $dbPath = $row['referencePath'];

        // Skip if file already exists at stored path
        if (file_exists($destination . $dbPath)) {
          continue;
        }

        // Try to find the file
        $pathsToTry = [
          str_replace('./', '', $dbPath),
          'uploads/slip_upload/' . basename($dbPath),
        ];

        $paymentDate = $row['referenceDate'] ?? $row['payment_date'];
        if ($paymentDate && $paymentDate != '0000-00-00 00:00:00') {
          $monthFolder = date('Y-F', strtotime($paymentDate));
          $pathsToTry[] = 'uploads/slip_upload/' . $monthFolder . '/' . basename($dbPath);

          $possibleFolders = glob($destination . 'uploads/slip_upload/*', GLOB_ONLYDIR);
          foreach ($possibleFolders as $folder) {
            $folderName = basename($folder);
            $pathsToTry[] = 'uploads/slip_upload/' . $folderName . '/' . basename($dbPath);
          }
        }

        $fileFound = false;
        $actualPath = null;

        foreach ($pathsToTry as $testPath) {
          if (file_exists($destination . $testPath)) {
            $fileFound = true;
            $actualPath = $testPath;
            break;
          }
        }

        if ($fileFound && $actualPath != $dbPath) {
          $totalToFix++;
          if ($totalToFix <= 20) {  // Show only first 20 in preview
            $previewRecords[] = [
              'id' => $row['id'],
              'customer' => 'CUS-' . sprintf('%06d', $row['user']),
              'old_path' => $dbPath,
              'new_path' => $actualPath
            ];
          }
        }
      }

      echo "<div class='large-12 panel columns'>";
      echo "<h4>Preview - Records to be Fixed:</h4>";
      echo "<p><strong>Total records that will be fixed:</strong> <span style='color: orange;'>{$totalToFix}</span></p>";
      echo "</div>";

      if ($totalToFix > 0) {
        echo "<div class='large-12 columns'>";
        echo "<h5>Sample Records (First 20):</h5>";
        echo "<table style='width: 100%; border: 1px solid #ddd;'>";
        echo "<thead>";
        echo "<tr style='background: #f5f5f5;'>";
        echo "<th>Receipt ID</th>";
        echo "<th>Customer</th>";
        echo "<th>Current Path (Wrong)</th>";
        echo "<th>Will Update To (Correct)</th>";
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";

        foreach ($previewRecords as $record) {
          echo "<tr>";
          echo "<td>R-{$record['id']}</td>";
          echo "<td>{$record['customer']}</td>";
          echo "<td style='font-size: 11px; color: red;'>{$record['old_path']}</td>";
          echo "<td style='font-size: 11px; color: green;'>{$record['new_path']}</td>";
          echo "</tr>";
        }

        echo "</tbody>";
        echo "</table>";
        echo "</div>";
      } else {
        echo "<div class='alert-box success'>✅ All slip paths are already correct! No fixes needed.</div>";
      }

    } catch (PDOException $e) {
      echo "<div class='alert-box alert'>" . $e->getMessage() . "</div>";
    }
  }
  ?>

  <form method="post" onsubmit="return confirmFix();">
    <div class='large-12 columns' id="info-box"></div>

    <div class="large-12 panel columns">
      <?php if (!isset($_POST['fix_paths'])) { ?>
      <div class="alert-box warning radius">
        <strong>Warning:</strong> This will automatically update the database paths to match where files are actually located.
      </div>
      <div class="alert-box alert radius">
        I <?php echo $_SESSION['staffname']; ?>, confirm that I want to auto-fix the slip file paths.
      </div>
      <?php if ($totalToFix > 0) { ?>
      <button type="submit" name="fix_paths" class="button success radius">Fix <?php echo $totalToFix; ?> Path(s)</button>
      <?php } ?>
      <?php } ?>

      <a href="<?php echo $siteurl; ?>diagnose-slip-paths" class="button secondary radius">Back to Diagnostics</a>
      <a href="<?php echo $siteurl; ?>view-bankstatement" class="button radius">Back to Bank Statements</a>
    </div>
  </form>
</div>

<script type="text/javascript">
  function confirmFix() {
    return confirm('Are you sure you want to automatically fix the slip file paths?\n\nThis will update the database to match where files are actually located.');
  }
</script>

<style>
table {
  border-collapse: collapse;
}
table th, table td {
  padding: 10px;
  border: 1px solid #ddd;
  text-align: left;
  font-size: 12px;
}
table th {
  font-weight: bold;
}
</style>
