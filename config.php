<?php
if (!defined('direct')) {
  die('Sorry An Error Occured');
}

$destination = './upload/';
try {
  date_default_timezone_set('Indian/Maldives');

  $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
  $isLocal = in_array($serverName, ['localhost', '127.0.0.1'], true);

  if ($isLocal) {
    $db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=litusgro_app_litus_auto;charset=utf8mb4', 'root', '');
  } else {
    $db = new PDO('mysql:host=localhost;dbname=litusgro_app_litus_auto;charset=utf8', 'litusgro_sales_automobiles_admin', 'Hasheem@1993');
  }

  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $ex) {
  echo 'An Error Occured';
}

if (in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true)) {
    $host = "http://localhost/staff/staff/";
} else {
    $host = "https://litusautomobiles.com/staff/";
}

$siteurl = $host;

if (!function_exists('dateDifference')) {
  function dateDifference($startDate, $endDate)
  {
    $d1 = new DateTime($startDate);
    $d2 = new DateTime($endDate);
    $diff = $d1->diff($d2);
    return [
      'y' => $diff->y,
      'm' => $diff->m,
      'd' => $diff->d,
    ];
  }
}

if (!function_exists('count_days')) {
  function count_days($start_date, $end_date, $absolute = true)
  {
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $diff = $start->diff($end);

    return $absolute ? (int) $diff->format('%a') : (int) $diff->days * ($diff->invert ? -1 : 1);
  }
}
