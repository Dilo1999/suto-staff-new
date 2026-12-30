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
include_once 'function_payments_sync.php';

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
  $payment_amount = isset($_POST['paymentAmount']) ? (float) $_POST['paymentAmount'] : 0.0;
  $paid_amount = isset($_POST['paidAmount']) ? (float) $_POST['paidAmount'] : 0.0;
  $balance_amount = isset($_POST['balanceAmount']) ? (float) $_POST['balanceAmount'] : 0.0;
  $payment_date = date('Y-m-d H:i:s');
  $type = isset($_POST['type']) ? trim($_POST['type']) : 'first';
  $method = isset($_POST['method']) ? trim($_POST['method']) : 'cash';
  $member_id = isset($_POST['member_id']) ? (int) $_POST['member_id'] : 0;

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

      $result = uploadSlip('referencePathTransfer');
      if ($result['status'] === 'success') {
        $referencePath = $result['path'];
        $isSlipUploaded = 'yes';
      } else {
        send_json(400, [
          'status' => 'error',
          'title' => 'Transfer Slip Upload Error',
          'message' => $result['message'],
        ]);
      }
      break;

    case 'corporate':
      $referenceDate = $referenceDateCorporate;
      $referenceNumber = $referenceNumberCorporate;

      $result = uploadSlip('referencePathCorporate');
      if ($result['status'] === 'success') {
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
  if (!empty($referenceNumber)) {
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

  if (!empty($type)) {
    // Check if first payment exists
    $checkFirstQuery = "SELECT COUNT(*) FROM payments WHERE type = 'first' AND user = :member_id";
    $checkFirstSql = $db->prepare($checkFirstQuery);
    $checkFirstSql->execute([':member_id' => $member_id]);
    $firstCount = (int) $checkFirstSql->fetchColumn();

    if ($type === 'first') {
      // Block if first payment already exists
      if ($firstCount > 0) {
        send_json(409, [
          'status' => 'error',
          'title' => 'First Payment Already Exists',
          'message' => 'A first payment for this user already exists!',
        ]);
      }
    }

    if ($type === 'bookingfee') {
      // Block booking fee if first payment exists
      if ($firstCount > 0) {
        send_json(409, [
          'status' => 'error',
          'title' => 'Cannot Take Booking Fee',
          'message' => 'Booking fee cannot be taken after the first payment has been made!',
        ]);
      }

      // Check if booking fee already reached 2 payments
      $checkBookingQuery = "SELECT COUNT(*) FROM payments WHERE type = 'bookingfee' AND user = :member_id";
      $checkBookingSql = $db->prepare($checkBookingQuery);
      $checkBookingSql->execute([':member_id' => $member_id]);
      $bookingCount = (int) $checkBookingSql->fetchColumn();

      if ($bookingCount >= 2) {
        send_json(409, [
          'status' => 'error',
          'title' => 'Booking Fee Limit Reached',
          'message' => 'You cannot take more than 2 booking fee payments for this user.',
        ]);
      }
    }
  }

  // Start transaction
  $db->beginTransaction();
  $master_type = 'normal';

  //Payment Master Table
  $pay_master = "INSERT into payment_master(user, referenceDate, referenceNumber, referencePath, isSlipUploaded, agent_id, taken_by, type, method, payment_date, amount, balance, isFirstPay)
  VALUES(:member_id, :referenceDate, :referenceNumber, :referencePath, :isSlipUploaded, :agent_id, :taken_by, :type, :method, :payment_date, :amount, :balance, :isFirstPay)";

  $pay_master_stmt = $db->prepare($pay_master);
  $pay_master_stmt->execute([
    ':member_id' => $member_id,
    ':referenceDate' => $referenceDate,
    ':referenceNumber' => $referenceNumber,
    ':referencePath' => $referencePath,
    ':isSlipUploaded' => $isSlipUploaded,
    ':type' => $master_type,
    ':method' => $method,
    ':payment_date' => $payment_date,
    ':amount' => $payment_amount,
    ':balance' => $balance_amount - $payment_amount,
    ':isFirstPay' => true,
    ':taken_by' => $_SESSION['staff_id'],
    ':agent_id' => $_SESSION['agent_id'],
  ]);
  $payment_master_id = $db->lastInsertId();
  //Payment Master Table

  $pay_monthly = "INSERT into payments(user, referenceDate, referenceNumber, agent_id, taken_by, method, payment_date, amount, type, balance, payment_master_id)
  VALUES(:member_id, :referenceDate, :referenceNumber, :agent_id, :taken_by, :method, :payment_date, :amount, :type, :balance, :payment_master_id)";
  $pay_monthly_stmt = $db->prepare($pay_monthly);
  $pay_monthly_stmt->execute([
    ':member_id' => $member_id,
    ':referenceDate' => $referenceDate,
    ':referenceNumber' => $referenceNumber,
    ':method' => $method,
    ':payment_date' => $payment_date,
    ':amount' => $payment_amount,
    ':type' => $type,
    ':balance' => $balance_amount - $payment_amount,
    ':taken_by' => $_SESSION['staff_id'],
    ':agent_id' => $_SESSION['agent_id'],
    ':payment_master_id' => $payment_master_id,
  ]);

  // === UPDATE MEMBER STATUS ===
  if ($balance_amount - $payment_amount <= 0) {
    $status = 'booked';
  } else {
    $status = 'pending';
  }

  $memberSql = $db->prepare('UPDATE members SET status = :status WHERE id = :member_id LIMIT 1');
  $memberSql->execute([
    ':status' => $status,
    ':member_id' => $member_id,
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
