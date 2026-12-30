<?php

function uploadSlip($fileInputName, $dateString = null)
{
  include 'config.php'; // Make sure $destination is defined

  if (!isset($_FILES[$fileInputName])) {
    return ['status' => 'error', 'path' => '', 'message' => "File input '$fileInputName' not found."];
  }

  $file = $_FILES[$fileInputName];

  if ($file['error'] !== UPLOAD_ERR_OK) {
    $phpErrors = [
      UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive.',
      UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive.',
      UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded.',
      UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
      UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder.',
      UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
      UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
    ];
    $errorMsg = $phpErrors[$file['error']] ?? 'Unknown upload error.';
    return ['status' => 'error', 'path' => '', 'message' => "Upload error: $errorMsg"];
  }

  $dateString = $dateString ?? date('Y-m-d');

  // Folder as "YYYY-MonthName", e.g., "2025-November"
  $monthFolder = date('Y-F', strtotime($dateString));
  $uploadFolder = rtrim($destination, '/') . '/slip_upload/' . $monthFolder . '/';

  if (!is_dir($uploadFolder)) {
    if (!mkdir($uploadFolder, 0755, true)) {
      return ['status' => 'error', 'path' => '', 'message' => 'Failed to create folder: ' . $uploadFolder];
    }
  }

  $originalName = $file['name'];
  $ext = pathinfo($originalName, PATHINFO_EXTENSION);
  $filename = pathinfo($originalName, PATHINFO_FILENAME);

  // Append date and unique identifier to prevent file collisions
  $uniqueId = uniqid('', true); // Generates unique ID with microsecond precision
  $newName = $filename . '-' . $dateString . '-' . $uniqueId . '.' . $ext;

  $fullPath = $uploadFolder . $newName;

  if (!is_writable($uploadFolder)) {
    return ['status' => 'error', 'path' => '', 'message' => 'Upload folder is not writable: ' . $uploadFolder];
  }

  if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
    $lastError = error_get_last();
    return [
      'status' => 'error',
      'path' => '',
      'message' => 'Failed to move uploaded file. Tmp: ' . $file['tmp_name'] . ' Dest: ' . $fullPath . '. PHP error: ' . ($lastError['message'] ?? 'unknown'),
    ];
  }

  return ['status' => 'success', 'path' => $fullPath, 'message' => 'File uploaded successfully.'];
}
