


<?php
require_once 'config.php';

if (isset($_GET['type']) && $_GET['type'] === 'check_reference') {
  $referenceNumber = trim($_GET['referenceNumber'] ?? '');
  if ($referenceNumber !== '') {
    $stmt = $db->prepare('SELECT COUNT(*) as cnt FROM payment_master WHERE CONVERT(referenceNumber USING utf8) = :ref');
    $stmt->execute([':ref' => $referenceNumber]);
    $exists = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'] > 0;
    echo $exists ? 'exists' : 'notfound';
    exit();
  }
  echo 'invalid';
  exit();
}
