<?php
session_start();
ob_start();
error_reporting(E_ALL);

if (!defined('direct')) {
  define('direct', 'true');
}
if (!isset($_SESSION['staff_id'])) {
  header('Location: login.php');
  exit();
}
include_once 'config.php';
include_once 'functions_upload_slip.php';
include_once 'function_sync_payments.php';

// Ensure the slip upload folder exists
$uploadDir = rtrim($destination, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'slip_upload' . DIRECTORY_SEPARATOR;
if (!is_dir($uploadDir)) {
  @mkdir($uploadDir, 0755, true);
}

// JSON response helper
function send_json($http_code = 200, $data = [])
{
  http_response_code($http_code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data);
  exit();
}

try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['process_payment'])) {
    send_json(400, ['status' => 'error', 'title' => 'Bad Request', 'message' => 'Invalid request method.']);
  }

  if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['process_payment'])) {
    send_json(400, ['status' => 'error', 'title' => 'Bad Request', 'message' => 'Invalid request method.']);
  }

  // Numeric amounts
  $payment_amount = isset($_POST['amount']) ? (float) $_POST['amount'] : 0.0;
  $method = isset($_POST['method']) ? trim($_POST['method']) : 'cash';
  $payment_master_id = isset($_POST['payment_master_id']) ? (int) $_POST['payment_master_id'] : 0;
  $member_id = isset($_POST['member_id']) ? (int) $_POST['member_id'] : 0;
  $payment_date = isset($_POST['payment_date']) ? $_POST['payment_date'] : 0;

  $old_referenceNumber = $_POST['old_referenceNumber'] ?? null;
  $old_referenceDate = $_POST['old_referenceDate'] ?? null;
  $old_referencePath = $_POST['old_referencePath'] ?? null;

  // Reference fields (used depending on method)
  $referenceNumberCard = $_POST['referenceNumberCard'] ?? null;

  $referenceDateCheque = $_POST['referenceDateCheque'] ?? null;
  $referenceNumberCheque = $_POST['referenceNumberCheque'] ?? null;

  $referenceDateTransfer = $_POST['referenceDateTransfer'] ?? null;
  $referenceNumberTransfer = $_POST['referenceNumberTransfer'] ?? null;

  $referenceDateCorporate = $_POST['referenceDateCorporate'] ?? null;
  $referenceNumberCorporate = $_POST['referenceNumberCorporate'] ?? null;

  // Defaults
  $referenceDate = null;
  $referenceNumber = null;
  $referencePath = null;
  $isSlipUploaded = 'no';

  switch ($method) {
    case 'card':
      $referenceNumber = $referenceNumberCard;
      break;

    case 'cheque':
      $referenceDate = $referenceDateCheque;
      $referenceNumber = $referenceNumberCheque;
      break;

    case 'banktransfer':
      $referenceDate = $referenceDateTransfer;
      $referenceNumber = $referenceNumberTransfer;
      $pathResult = uploadSlip('referencePathTransfer');

      if ($old_referencePath) {
        $referencePath = $old_referencePath;
        $isSlipUploaded = 'yes';
      } elseif ($pathResult['status'] === 'success') {
        $referencePath = $pathResult['path'];
        $isSlipUploaded = 'yes';
      } else {
        send_json(400, [
          'status' => 'error',
          'title' => 'Transfer Slip Upload Error',
          'message' => $pathResult['message'],
        ]);
      }
      break;

    case 'corporate':
      $referenceDate = $referenceDateCorporate;
      $referenceNumber = $referenceNumberCorporate;
      $result = uploadSlip('referencePathCorporate');

      if ($old_referencePath) {
        $referencePath = $old_referencePath;
        $isSlipUploaded = 'yes';
      } elseif ($result['status'] === 'success') {
        $referencePath = $result['path'];
        $isSlipUploaded = 'yes';
      } else {
        send_json(400, [
          'status' => 'error',
          'title' => 'Corporate Slip Upload Error',
          'message' => $result['message'],
        ]);
      }
      break;

    default:
      $referenceDate = null;
      $referenceNumber = null;
      $referencePath = null;
      $isSlipUploaded = 'no';
      break;
  }

  // Prevent duplicate reference numbers (if provided)
  if (!empty($referenceNumber) && $old_referenceNumber != $referenceNumber) {
    $checkRefQuery = 'SELECT COUNT(*) FROM payment_master WHERE CONVERT(referenceNumber USING utf8) = :referenceNumber';
    $checkRefSql = $db->prepare($checkRefQuery);
    $checkRefSql->execute([':referenceNumber' => $referenceNumber]);
    $checkRefCount = (int) $checkRefSql->fetchColumn();
    if ($checkRefCount > 0) {
      send_json(409, [
        'status' => 'error',
        'title' => 'Duplicate Reference Number',
        'message' => "Reference number {$referenceNumber} already exists!",
      ]);
    }
  }

  // Start transaction
  $db->beginTransaction();

  $lastBalanceQuery = "SELECT amount, balance
  FROM payment_master
  WHERE user = :member_id AND DATE(payment_date) <= :payment_date
  ORDER BY payment_date DESC, id DESC
  LIMIT 1";

  $lastBalanceStmt = $db->prepare($lastBalanceQuery);
  $lastBalanceStmt->execute([
    ':member_id' => $member_id,
    ':payment_date' => $payment_date,
  ]);

  $lastRow = $lastBalanceStmt->fetch(PDO::FETCH_ASSOC);
  $lastBalance = $lastRow ? (float) $lastRow['balance'] : 0;
  $lastPayment = $lastRow ? (float) $lastRow['amount'] : 0;
  $newBalance = $lastBalance + $lastPayment - (float) $payment_amount;

  // 3. Insert or update payment_master with new balance
  $update_pay_master = "UPDATE payment_master
  SET referenceDate = :referenceDate,
  referenceNumber = :referenceNumber,
  referencePath = :referencePath,
  isSlipUploaded = :isSlipUploaded,
  method = :method,
  amount = :amount,
  balance = :balance
  WHERE id = :payment_master_id";

  $update_master_stmt = $db->prepare($update_pay_master);
  $update_master_stmt->execute([
    ':referenceDate' => $referenceDate,
    ':referenceNumber' => $referenceNumber,
    ':referencePath' => $referencePath,
    ':isSlipUploaded' => $isSlipUploaded,
    ':method' => $method,
    ':amount' => $payment_amount,
    ':balance' => $newBalance,
    ':payment_master_id' => $payment_master_id,
  ]);

  $update_pay = "UPDATE payments
  SET method = :method,
  amount = :amount,
  balance = :balance
  WHERE payment_master_id = :payment_master_id";

  $update_stmt = $db->prepare($update_pay);
  $update_stmt->execute([
    ':method' => $method,
    ':amount' => $payment_amount,
    ':balance' => $newBalance,
    ':payment_master_id' => $payment_master_id,
  ]);

  // Commit
  $db->commit();

  send_json(200, [
    'status' => 'success',
    'title' => 'Success!',
    'message' => 'Payment taken successfully.',
  ]);
} catch (PDOException $e) {
  if (isset($db) && $db->inTransaction()) {
    $db->rollBack();
  }
  send_json(500, [
    'status' => 'error',
    'title' => 'Database Error',
    'message' => $e->getMessage(),
  ]);
} catch (Exception $ex) {
  if (isset($db) && $db->inTransaction()) {
    $db->rollBack();
  }
  send_json(400, [
    'status' => 'error',
    'title' => 'Error',
    'message' => $ex->getMessage(),
  ]);
}
