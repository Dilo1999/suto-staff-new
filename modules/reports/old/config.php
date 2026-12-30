<?php
$languages = array('ru', 'de', 'zh', 'es');
$siteurl = "http://localhost/staff/";
$siteurl = "http://localhost/staff/";


define('MYSQL_HOSTNAME',  'localhost');  /* hostname */
define('MYSQL_USERNAME',  'root');       /* username */
define('MYSQL_PASSWORD',  '');  /* password */
define('MYSQL_DATABASE',  'litusautonew'); /* database */

$config = array(
  'username' => '' . MYSQL_USERNAME . '',
  'password' => '' . MYSQL_PASSWORD . '',
  'database' => '' . MYSQL_DATABASE . ''
);

$db = new mysqli(MYSQL_HOSTNAME, MYSQL_USERNAME, MYSQL_PASSWORD, MYSQL_DATABASE);
if ($db->connect_errno > 0) {
  die('Unable to connect db');
}


function clean_url($text)
{


  $text = strtolower($text);
  $code_entities_match = array('FROM', '&quot;', 'é', '!', '@', '#', '$', '%', '^', '&', '*', '(', ')', '+', '{', '}', '|', ':', '"', '<', '>', '?', '[', ']', '', ';', "'", ',', '.', '_', '/', '*', '+', '~', '`', '=', ' ', '---', '--', '--');
  $code_entities_replace = array('', '', 'e', '-', '-', '', '', '', '-', '-', '', '', '', '', '', '', '', '-', '', '', '', '', '', '', '', '', '', '-', '', '-', '-', '', '', '', '', '', '-', '-', '-', '-');
  $text = str_replace($code_entities_match, $code_entities_replace, $text);
  return $text;
}


function clean($txt)
{
  $remove = array('SELECT', '@version', 'UNION', ';', 'ORDER', 'FROM', 'UPDATE', 'WHERE', 'DELETE', '%');
  $txt = str_replace($remove, "", $txt);
  return $txt;
}
function date_diff1($check_in, $check_out)
{
  $start_ts = strtotime($check_in);

  $end_ts = strtotime($check_out);

  $diff = $end_ts - $start_ts;

  return round($diff / 86400);
}

function getRandomCode()
{
  $an = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ";
  $su = strlen($an) - 1;
  return substr($an, rand(0, $su), 1) .
    substr($an, rand(0, $su), 1) .
    substr($an, rand(0, $su), 1) .
    substr($an, rand(0, $su), 1) .
    substr($an, rand(0, $su), 1) .
    substr($an, rand(0, $su), 1);
}
function count_days($a, $b)
{
  // First we need to break these dates into their constituent parts:
  $gd_a = getdate($a);
  $gd_b = getdate($b);

  // Now recreate these timestamps, based upon noon on each day
  // The specific time doesn't matter but it must be the same each day
  $a_new = mktime(12, 0, 0, $gd_a['mon'], $gd_a['mday'], $gd_a['year']);
  $b_new = mktime(12, 0, 0, $gd_b['mon'], $gd_b['mday'], $gd_b['year']);

  // Subtract these two numbers and divide by the number of seconds in a
  //  day. Round the result since crossing over a daylight savings time
  //  barrier will cause this time to be off by an hour or two.
  return round(abs($a_new - $b_new) / 86400);
}
// FILE PATH

$ConfigPath = "/jspace";
