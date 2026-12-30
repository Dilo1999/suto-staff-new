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
  $paid_amount = isset($_POST['amount']) ? (float) $_POST['amount'] : 0.0;
  $payment_discount = isset($_POST['payment_discount']) ? (float) $_POST['payment_discount'] : 0.0;
  $final_amount = isset($_POST['final_amount']) ? (float) $_POST['final_amount'] : 0.0;
  $monthly_payment = isset($_POST['monthly_payment']) ? (float) $_POST['monthly_payment'] : 0.0;
  $installment_balance = isset($_POST['installment_balance']) ? (float) $_POST['installment_balance'] : 0.0;
  $o_pay_balance = isset($_POST['o_pay_balance']) ? (float) $_POST['o_pay_balance'] : 0.0;
  $balance = isset($_POST['balance']) ? (float) $_POST['balance'] : 0.0;

  $remarks = isset($_POST['remarks']) ? trim($_POST['remarks']) : '';
  $payment_date = date('Y-m-d H:i:s');
  $next_due_date = isset($_POST['next_due_date']) ? trim($_POST['next_due_date']) : null;
  $method = isset($_POST['method']) ? trim($_POST['method']) : 'cash';

  $expiredCustomer = isset($_POST['expiredCustomer']) ? trim($_POST['expiredCustomer']) : false;
  $installment_id = isset($_POST['installment_id']) ? (int) $_POST['installment_id'] : 0;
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

  // Start transaction
  $db->beginTransaction();
  $master_type = 'normal';

  $x = (float) $final_amount == 0 ? (float) $paid_amount : $final_amount;

  // Branching logic similar to your snippet
  if ($expiredCustomer && number_format($balance, 2) == number_format($x, 2)) {
    // final payment for expired customer
    $type = 'final';
    $status = 'complete';
    $balance -= $x;

    // Insert into payment_master
    $sql = "INSERT INTO payment_master(user, referenceDate, referenceNumber, referencePath, isSlipUploaded, agent_id, taken_by, type, method, payment_date, installment_id, max_discount, amount, balance, needDiscountApproval, isDiscountApproved, remarks)
    VALUES(:user, :referenceDate, :referenceNumber, :referencePath, :isSlipUploaded, :agent_id, :taken_by, :type, :method, :payment_date, :installment_id, :max_discount, :amount, :balance, :needDiscountApproval, :isDiscountApproved, :remarks)";
    $q = $db->prepare($sql);
    $q->execute([
      ':user' => $member_id,
      ':referenceDate' => $referenceDate,
      ':referenceNumber' => $referenceNumber,
      ':referencePath' => $referencePath,
      ':isSlipUploaded' => $isSlipUploaded,
      ':type' => $master_type,
      ':method' => $method,
      ':payment_date' => $payment_date,
      ':installment_id' => $installment_id,
      ':amount' => (float) ($paid_amount = $payment_discount) ? 0 : $x,
      ':max_discount' => (float) $payment_discount,
      ':balance' => (float) $balance,
      ':taken_by' => $_SESSION['staff_id'],
      ':agent_id' => $_SESSION['agent_id'] ?? null,
      ':needDiscountApproval' => $payment_discount > 0 ? '1' : '0',
      ':isDiscountApproved' => 'no',
      ':remarks' => $remarks,
    ]);
    $payment_master_id = $db->lastInsertId();

    // payments insert: full balance_after_dscount
    $sql = "INSERT INTO payments(user, referenceDate, referenceNumber, agent_id, taken_by, payment_of, method, payment_date, installment_id, amount, max_discount, type, balance, payment_master_id)
    VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :payment_of, :method, :payment_date, :installment_id, :amount, :max_discount, :type, :balance, :payment_master_id)";
    $q = $db->prepare($sql);
    $q->execute([
      ':user' => $member_id,
      ':referenceDate' => $referenceDate,
      ':referenceNumber' => $referenceNumber,
      ':payment_of' => $next_due_date,
      ':method' => $method,
      ':payment_date' => $payment_date,
      ':installment_id' => $installment_id,
      ':amount' => (float) ($paid_amount = $payment_discount) ? 0 : $x,
      ':max_discount' => (float) $payment_discount,
      ':balance' => (float) $balance,
      ':type' => $type,
      ':taken_by' => $_SESSION['staff_id'],
      ':agent_id' => $_SESSION['agent_id'] ?? null,
      ':payment_master_id' => $payment_master_id,
    ]);
  } elseif (!$expiredCustomer && number_format($o_pay_balance, 2) == number_format($x, 2)) {
    // final payment for non-expired customer

    $type = 'final';
    $status = 'complete';
    $o_pay_balance -= $x;
    $balance = $o_pay_balance;

    $sql = "INSERT INTO payment_master(user, referenceDate, referenceNumber, referencePath, isSlipUploaded, agent_id, taken_by, type, method, payment_date, installment_id, max_discount, amount, balance, needDiscountApproval, isDiscountApproved, remarks)
    VALUES(:user, :referenceDate, :referenceNumber, :referencePath, :isSlipUploaded, :agent_id, :taken_by, :type, :method, :payment_date, :installment_id, :max_discount, :amount, :balance, :needDiscountApproval, :isDiscountApproved, :remarks)";
    $q = $db->prepare($sql);
    $q->execute([
      ':user' => $member_id,
      ':referenceDate' => $referenceDate,
      ':referenceNumber' => $referenceNumber,
      ':referencePath' => $referencePath,
      ':isSlipUploaded' => $isSlipUploaded,
      ':type' => $master_type,
      ':method' => $method,
      ':payment_date' => $payment_date,
      ':installment_id' => $installment_id,
      ':amount' => (float) ($paid_amount = $payment_discount) ? 0 : $x,
      ':max_discount' => $payment_discount,
      ':balance' => $balance,
      ':taken_by' => $_SESSION['staff_id'],
      ':agent_id' => $_SESSION['agent_id'] ?? null,
      ':needDiscountApproval' => '0',
      ':isDiscountApproved' => 'yes',
      ':remarks' => $remarks,
    ]);
    $payment_master_id = $db->lastInsertId();

    $sql = "INSERT INTO payments(user, referenceDate, referenceNumber, agent_id, taken_by, payment_of, method, payment_date, installment_id, amount, max_discount, type, balance, payment_master_id)
    VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :payment_of, :method, :payment_date, :installment_id, :amount, :max_discount, :type, :balance, :payment_master_id)";
    $q = $db->prepare($sql);
    $q->execute([
      ':user' => $member_id,
      ':referenceDate' => $referenceDate,
      ':referenceNumber' => $referenceNumber,
      ':payment_of' => $next_due_date,
      ':method' => $method,
      ':payment_date' => $payment_date,
      ':installment_id' => $installment_id,
      ':amount' => (float) ($paid_amount = $payment_discount) ? 0 : $x,
      ':max_discount' => $payment_discount,
      ':balance' => $balance,
      ':type' => $type,
      ':taken_by' => $_SESSION['staff_id'],
      ':agent_id' => $_SESSION['agent_id'] ?? null,
      ':payment_master_id' => $payment_master_id,
    ]);
  } else {
    if ($payment_discount > 0) {
      // final payment for non-expired

      $type = 'final';
      $status = 'complete';
      $balance = $paid_amount - ($x + $payment_discount);

      $sql = "INSERT INTO payment_master(user, referenceDate, referenceNumber, referencePath, isSlipUploaded, agent_id, taken_by, type, method, payment_date, installment_id, max_discount, amount, balance, needDiscountApproval, isDiscountApproved, remarks)
      VALUES(:user, :referenceDate, :referenceNumber, :referencePath, :isSlipUploaded, :agent_id, :taken_by, :type, :method, :payment_date, :installment_id, :max_discount, :amount, :balance, :needDiscountApproval, :isDiscountApproved, :remarks)";
      $q = $db->prepare($sql);
      $q->execute([
        ':user' => $member_id,
        ':referenceDate' => $referenceDate,
        ':referenceNumber' => $referenceNumber,
        ':referencePath' => $referencePath,
        ':isSlipUploaded' => $isSlipUploaded,
        ':type' => $master_type,
        ':method' => $method,
        ':payment_date' => $payment_date,
        ':installment_id' => $installment_id,
        ':amount' => $x,
        ':max_discount' => $payment_discount,
        ':balance' => $balance,
        ':taken_by' => $_SESSION['staff_id'],
        ':agent_id' => $_SESSION['agent_id'] ?? null,
        ':needDiscountApproval' => '0',
        ':isDiscountApproved' => 'yes',
        ':remarks' => $remarks,
      ]);
      $payment_master_id = $db->lastInsertId();

      $sql = "INSERT INTO payments(user, referenceDate, referenceNumber, agent_id, taken_by, payment_of, method, payment_date, installment_id, amount, max_discount, type, balance, payment_master_id)
      VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :payment_of, :method, :payment_date, :installment_id, :amount, :max_discount, :type, :balance, :payment_master_id)";
      $q = $db->prepare($sql);
      $q->execute([
        ':user' => $member_id,
        ':referenceDate' => $referenceDate,
        ':referenceNumber' => $referenceNumber,
        ':payment_of' => $next_due_date,
        ':method' => $method,
        ':payment_date' => $payment_date,
        ':installment_id' => $installment_id,
        ':amount' => $x,
        ':max_discount' => $payment_discount,
        ':balance' => $balance,
        ':type' => $type,
        ':taken_by' => $_SESSION['staff_id'],
        ':agent_id' => $_SESSION['agent_id'] ?? null,
        ':payment_master_id' => $payment_master_id,
      ]);
    } else {
      // Partial / installment allocation logic

      $type = 'installment';
      $status = 'active';
      $balance = (float) $balance - (float) $paid_amount;

      $sql = "INSERT INTO payment_master(user, referenceDate, referenceNumber, referencePath, isSlipUploaded, agent_id, taken_by, type, method, payment_date, installment_id, max_discount, amount, balance, discountGiven, needDiscountApproval, isDiscountApproved, remarks)
      VALUES(:user, :referenceDate, :referenceNumber, :referencePath, :isSlipUploaded, :agent_id, :taken_by, :type, :method, :payment_date, :installment_id, :max_discount, :amount, :balance, :discountGiven, :needDiscountApproval, :isDiscountApproved, :remarks)";
      $q = $db->prepare($sql);
      $q->execute([
        ':user' => $member_id,
        ':referenceDate' => $referenceDate,
        ':referenceNumber' => $referenceNumber,
        ':referencePath' => $referencePath,
        ':isSlipUploaded' => $isSlipUploaded,
        ':type' => $master_type,
        ':method' => $method,
        ':payment_date' => $payment_date,
        ':installment_id' => $installment_id,
        ':amount' => $x,
        ':max_discount' => $payment_discount,
        ':balance' => $balance,
        ':taken_by' => $_SESSION['staff_id'],
        ':agent_id' => $_SESSION['agent_id'] ?? null,
        ':discountGiven' => $payment_discount > 0 ? '1' : '0',
        ':needDiscountApproval' => $payment_discount > 0 ? '1' : '0',
        ':isDiscountApproved' => 'no',
        ':remarks' => $remarks,
      ]);
      $payment_master_id = $db->lastInsertId();

      // Distribute $x across due payments (your original do...while logic)
      $remaining = $x;
      // Loop allocating payment amounts to existing payment rows or monthly payments
      do {
        // Check for existing unpaid payment items for this user/payment_of (same as your code)
        $balancePay = 'SELECT * FROM payments WHERE user = :user AND payment_of = :payment_of AND balance > 0';
        $balanceSql = $db->prepare($balancePay);
        $balanceSql->execute([
          ':user' => $member_id,
          ':payment_of' => $next_due_date,
        ]);

        $balanceCount = $balanceSql->rowCount();

        if ($balanceCount > 0) {
          $balanceRowsList = $balanceSql->fetchAll(PDO::FETCH_ASSOC);
          foreach ($balanceRowsList as $balanceRow) {
            $m_balance = (float) $balanceRow['balance'];
            if ($remaining >= $m_balance) {
              // cover full m_balance
              $sql = "INSERT INTO payments(user, referenceDate, referenceNumber, agent_id, taken_by, payment_of, method, payment_date, installment_id, amount, max_discount, type, balance, payment_master_id)
                                  VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :payment_of, :method, :payment_date, :installment_id, :amount, :max_discount, :type, :balance, :payment_master_id)";
              $q = $db->prepare($sql);
              $q->execute([
                ':user' => $member_id,
                ':referenceDate' => $referenceDate,
                ':referenceNumber' => $referenceNumber,
                ':payment_of' => $next_due_date,
                ':method' => $method,
                ':payment_date' => $payment_date,
                ':installment_id' => $installment_id,
                ':amount' => (float) $m_balance,
                ':max_discount' => $payment_discount,
                ':type' => $type,
                ':balance' => 0.0,
                ':taken_by' => $_SESSION['staff_id'],
                ':agent_id' => $_SESSION['agent_id'] ?? null,
                ':payment_master_id' => $payment_master_id,
              ]);
              $remaining -= $m_balance;
              $old_due_date = strtotime('+1 months', strtotime($next_due_date));
              $next_due_date = date('Y-m-d H:i:s', $old_due_date);
            } else {
              // partial payment toward m_balance
              $m_due = (float) $m_balance - (float) $remaining;
              $sql = "INSERT INTO payments(user, referenceDate, referenceNumber, agent_id, taken_by, payment_of, method, payment_date, installment_id, amount, max_discount, type, balance, payment_master_id)
                                  VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :payment_of, :method, :payment_date, :installment_id, :amount, :max_discount, :type, :balance, :payment_master_id)";
              $q = $db->prepare($sql);
              $q->execute([
                ':user' => $member_id,
                ':referenceDate' => $referenceDate,
                ':referenceNumber' => $referenceNumber,
                ':payment_of' => $next_due_date,
                ':method' => $method,
                ':payment_date' => $payment_date,
                ':installment_id' => $installment_id,
                ':amount' => (float) $remaining,
                ':max_discount' => $payment_discount,
                ':type' => $type,
                ':balance' => (float) $m_due,
                ':taken_by' => $_SESSION['staff_id'],
                ':agent_id' => $_SESSION['agent_id'] ?? null,
                ':payment_master_id' => $payment_master_id,
              ]);
              $remaining = 0;
            }
            if ($remaining <= 0) {
              break;
            }
          }
        } else {
          // no existing due rows: use monthly_payment as basis
          $m_payment = (float) $monthly_payment;
          if ($remaining >= $m_payment && $m_payment > 0) {
            $sql = "INSERT INTO payments(user, referenceDate, referenceNumber, agent_id, taken_by, payment_of, method, payment_date, installment_id, amount, max_discount, type, balance, payment_master_id)
                              VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :payment_of, :method, :payment_date, :installment_id, :amount, :max_discount, :type, :balance, :payment_master_id)";
            $q = $db->prepare($sql);
            $q->execute([
              ':user' => $member_id,
              ':referenceDate' => $referenceDate,
              ':referenceNumber' => $referenceNumber,
              ':payment_of' => $next_due_date,
              ':method' => $method,
              ':payment_date' => $payment_date,
              ':installment_id' => $installment_id,
              ':amount' => (float) $m_payment,
              ':max_discount' => $payment_discount,
              ':type' => $type,
              ':balance' => 0.0,
              ':taken_by' => $_SESSION['staff_id'],
              ':agent_id' => $_SESSION['agent_id'] ?? null,
              ':payment_master_id' => $payment_master_id,
            ]);
            $remaining -= $m_payment;
            $old_due_date = strtotime('+1 months', strtotime($next_due_date));
            $next_due_date = date('Y-m-d H:i:s', $old_due_date);
          } else {
            // partial for monthly payment or remaining < monthly payment
            $m_balance = (float) $monthly_payment - (float) $remaining;
            $sql = "INSERT INTO payments(user, referenceDate, referenceNumber, agent_id, taken_by, payment_of, method, payment_date, installment_id, amount, max_discount, type, balance, payment_master_id)
            VALUES(:user, :referenceDate, :referenceNumber, :agent_id, :taken_by, :payment_of, :method, :payment_date, :installment_id, :amount, :max_discount, :type, :balance, :payment_master_id)";
            $q = $db->prepare($sql);
            $q->execute([
              ':user' => $member_id,
              ':referenceDate' => $referenceDate,
              ':referenceNumber' => $referenceNumber,
              ':payment_of' => $next_due_date,
              ':method' => $method,
              ':payment_date' => $payment_date,
              ':installment_id' => $installment_id,
              ':amount' => (float) $remaining,
              ':max_discount' => $payment_discount,
              ':type' => $type,
              ':balance' => (float) $m_balance,
              ':taken_by' => $_SESSION['staff_id'],
              ':agent_id' => $_SESSION['agent_id'] ?? null,
              ':payment_master_id' => $payment_master_id,
            ]);
            $remaining = 0;
          }
        }
      } while ($remaining > 0);
    }
  }

  // Update installments table with new balance and next_due_date
  $sql = 'UPDATE installments SET balance = :balance, next_due_date = :next_due_date WHERE id = :installment';
  $q = $db->prepare($sql);
  $q->execute([
    ':balance' => $balance,
    ':next_due_date' => $next_due_date,
    ':installment' => $installment_id,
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
