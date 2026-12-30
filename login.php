<?php
ob_start();
define('direct', 'true');
include 'config.php';

if (isset($_POST['submit'])) {
  $username = strip_tags($_POST['username']);
  $password = strip_tags($_POST['password']);
  $password = hash('sha256', $password);

  if (empty($username)) {
    die('Please Enter UserName');
  } elseif (empty($password)) {
    die('Please Enter Password');
  } else {
    try {
      $loginQuery = "SELECT id, level, username, agent_id, fullname
            FROM sales_staff
            WHERE username=:username AND password=:password AND status=:status LIMIT 1";

      $loginSql = $db->prepare($loginQuery);
      $loginSql->execute([':username' => $username, ':password' => $password, ':status' => '1']);
      $loginRows = $loginSql->fetchAll(PDO::FETCH_ASSOC);

      if (count($loginRows) > 0) {
        $row = $loginRows[0];

        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
        ini_set('session.cookie_secure', $isLocal ? 0 : 1);
        session_start();

        $_SESSION['staffname'] = $row['fullname'];
        $_SESSION['staff_id'] = $row['id'];
        $_SESSION['agent_id'] = $row['agent_id'];
        $_SESSION['user_level'] = $row['level'];

        session_write_close();
        header('Location: index.php');
        exit();
      }
    } catch (PDOException $ex) {
      print_r($db->errorInfo());
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en" dir="ltr">
   <head>
      <meta charset="utf-8">
      <title>LOGIN</title>
      <link rel="stylesheet" href="login_style.css">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"/>
   </head>
   <body>
      <div class="container">
         <header>
            <img src="./images/LA.png" alt="">
         </header>

         <form action="" method="post">

            <div class="input-field">
               <input type="text" name="username" required>
               <label>Username</label>
            </div>
            <div class="input-field">
               <input class="pswrd" type="password" name="password" required>
               <span class="show">SHOW</span>
               <label>Password</label>
            </div>
            <div class="button">
               <div class="inner"></div>
               <button name="submit">LOGIN</button>
            </div>
         </form>
      </div>
      <script>
         var input = document.querySelector('.pswrd');
         var show = document.querySelector('.show');
         show.addEventListener('click', active);

         function active(){
           if(input.type === "password"){
             input.type = "text";
             show.style.color = "#1DA1F2";
             show.textContent = "HIDE";
           }else{
             input.type = "password";
             show.textContent = "SHOW";
             show.style.color = "#111";
           }
         }
      </script>
   </body>
</html>
