<?php
ob_start();
// session_start(); //to ensure you are using same session
session_destroy(); //destroy the session
header("location:http://localhost/staff"); //to redirect back to "index.php" after logging out
// header("location:https://litusautomobiles.com/staff/login.php");
exit();

