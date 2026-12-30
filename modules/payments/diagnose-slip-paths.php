<?php
if (!defined('direct')) {
  die('Sorry');
}
?>

<div class="row">
  <h3>DIAGNOSTIC: Payment Slip File Paths</h3>

  <?php
  try {
    // Get all payments with slip uploads
    $slipQuery = "SELECT id, user, referenceNumber, referenceDate, referencePath, isSlipUploaded, payment_date
    FROM payment_master
    WHERE isSlipUploaded = 'yes' AND referencePath IS NOT NULL AND referencePath != ''
    ORDER BY id DESC
    LIMIT 100";

    $slipSql = $db->prepare($slipQuery);
    $slipSql->execute();
    $slipRows = $slipSql->fetchAll(PDO::FETCH_ASSOC);

    $totalSlips = count($slipRows);
    $foundSlips = 0;
    $missingSlips = 0;
    $issues = [];

    foreach ($slipRows as $row) {
      $dbPath = $row['referencePath'];

      // Try different path variations
      $pathsToTry = [
        $dbPath,  // Original path from database
        str_replace('./', '', $dbPath),  // Remove leading ./
        'uploads/slip_upload/' . basename($dbPath),  // Direct in slip_upload folder
      ];

      // Extract date from record to check month folder
      $paymentDate = $row['referenceDate'] ?? $row['payment_date'];
      if ($paymentDate && $paymentDate != '0000-00-00 00:00:00') {
        $monthFolder = date('Y-F', strtotime($paymentDate));
        $pathsToTry[] = 'uploads/slip_upload/' . $monthFolder . '/' . basename($dbPath);
      }

      $fileFound = false;
      $actualPath = null;

      foreach ($pathsToTry as $testPath) {
        $fullPath = $destination . $testPath;
        if (file_exists($fullPath)) {
          $fileFound = true;
          $actualPath = $testPath;
          $foundSlips++;
          break;
        }
      }

      if (!$fileFound) {
        $missingSlips++;
        $issues[] = [
          'id' => $row['id'],
          'customer' => 'CUS-' . sprintf('%06d', $row['user']),
          'reference' => $row['referenceNumber'],
          'db_path' => $dbPath,
          'payment_date' => $paymentDate,
          'status' => 'missing'
        ];
      } else if ($actualPath != $dbPath) {
        $issues[] = [
          'id' => $row['id'],
          'customer' => 'CUS-' . sprintf('%06d', $row['user']),
          'reference' => $row['referenceNumber'],
          'db_path' => $dbPath,
          'actual_path' => $actualPath,
          'payment_date' => $paymentDate,
          'status' => 'path_mismatch'
        ];
      }
    }

    echo "<div class='large-12 panel columns'>";
    echo "<h4>Summary:</h4>";
    echo "<p><strong>Total Slips Checked:</strong> {$totalSlips}</p>";
    echo "<p><strong>Files Found:</strong> <span style='color: green;'>{$foundSlips}</span></p>";
    echo "<p><strong>Files Missing:</strong> <span style='color: red;'>{$missingSlips}</span></p>";
    echo "<p><strong>Path Mismatches:</strong> <span style='color: orange;'>" . (count($issues) - $missingSlips) . "</span></p>";
    echo "</div>";

    if (count($issues) > 0) {
      echo "<div class='large-12 columns'>";
      echo "<h4>Issues Found:</h4>";
      echo "<table style='width: 100%; border: 1px solid #ddd;'>";
      echo "<thead>";
      echo "<tr style='background: #f5f5f5;'>";
      echo "<th>Receipt ID</th>";
      echo "<th>Customer</th>";
      echo "<th>Reference #</th>";
      echo "<th>Payment Date</th>";
      echo "<th>Database Path</th>";
      echo "<th>Actual Path</th>";
      echo "<th>Status</th>";
      echo "</tr>";
      echo "</thead>";
      echo "<tbody>";

      foreach ($issues as $issue) {
        $statusColor = $issue['status'] == 'missing' ? 'red' : 'orange';
        $statusText = $issue['status'] == 'missing' ? '❌ MISSING' : '⚠️ PATH MISMATCH';

        echo "<tr>";
        echo "<td>R-{$issue['id']}</td>";
        echo "<td>{$issue['customer']}</td>";
        echo "<td>{$issue['reference']}</td>";
        echo "<td>{$issue['payment_date']}</td>";
        echo "<td style='font-size: 11px;'>{$issue['db_path']}</td>";
        echo "<td style='font-size: 11px;'>" . ($issue['actual_path'] ?? 'N/A') . "</td>";
        echo "<td style='color: {$statusColor}; font-weight: bold;'>{$statusText}</td>";
        echo "</tr>";
      }

      echo "</tbody>";
      echo "</table>";
      echo "</div>";

      echo "<div class='large-12 panel columns' style='margin-top: 20px; background: #e7f4ff;'>";
      echo "<h4>🔧 How to Fix:</h4>";
      echo "<ol>";
      echo "<li>For <strong>PATH MISMATCH</strong>: The file exists but database path is wrong. Use the auto-fix tool.</li>";
      echo "<li>For <strong>MISSING FILES</strong>: The file doesn't exist anywhere. You need to:</li>";
      echo "<ul>";
      echo "<li>Check if files are in a backup</li>";
      echo "<li>Check if files are in a different folder on the live server</li>";
      echo "<li>Copy the slip_upload folder from live server to localhost</li>";
      echo "</ul>";
      echo "</ol>";
      echo "<a href='{$siteurl}fix-slip-paths' class='button success radius'>Auto-Fix Path Mismatches</a>";
      echo "</div>";
    } else {
      echo "<div class='alert-box success'>✅ All slip paths are correct! No issues found.</div>";
    }

    // Show folder structure
    echo "<div class='large-12 panel columns' style='margin-top: 20px; background: #fff3cd;'>";
    echo "<h4>📁 Slip Upload Folder Structure:</h4>";

    $slipUploadDir = $destination . 'uploads/slip_upload/';
    if (is_dir($slipUploadDir)) {
      $folders = array_filter(glob($slipUploadDir . '*'), 'is_dir');
      $files = array_filter(glob($slipUploadDir . '*'), 'is_file');

      echo "<p><strong>Root files (old slips):</strong> " . count($files) . "</p>";
      echo "<p><strong>Month folders:</strong> " . count($folders) . "</p>";

      if (count($folders) > 0) {
        echo "<ul>";
        foreach ($folders as $folder) {
          $folderName = basename($folder);
          $fileCount = count(glob($folder . '/*'));
          echo "<li><strong>{$folderName}</strong> - {$fileCount} files</li>";
        }
        echo "</ul>";
      }
    } else {
      echo "<p style='color: red;'>⚠️ Slip upload folder not found: {$slipUploadDir}</p>";
    }
    echo "</div>";

  } catch (PDOException $e) {
    echo "<div class='alert-box alert'>" . $e->getMessage() . "</div>";
  }
  ?>

  <div class="large-12 columns">
    <a href="<?php echo $siteurl; ?>view-bankstatement" class="button radius">Back</a>
  </div>
</div>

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
