<?php
require __DIR__ . '/auth.php';

$msg = "";
if(isset($_POST['submitBtnLogin'])) {
  check_csrf();
  // Same answer whether or not the account exists, so this page cannot be used to look up emails
  db_run($db, 'insert ignore into forgot_pw select email from login where email = ?', [trim($_POST['username'] ?? '')]);
  $msg = "If that account exists, the Admin has been notified and will reset the password in 1-3 business days.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Forgot Password</title>
   <link rel="stylesheet" href="../css/base.css">
   <link rel="stylesheet" href="../css/home.css">
</head>
<body>
<div class="container">
      <header class="header">
        <nav class="navbar">
          <a href="../home.html" class="nav-logo">Winterhold University</a>
          <ul class="nav-menu">
            <li class="nav-item">
              <a href="../home.html" class="nav-link register">Home</a>
            </li>
          </ul>
          <div class="hamburger">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
          </div>
        </nav>
      </header>
      <section class="login">
        <h1>Forgot Password</h1>
        <form method="post">
          <?= csrf_field() ?>
          <label for="fname">Email address</label><br />
          <input type="email" id="username" name="username" required  /><br />
          <br />
            <input type="submit" name="submitBtnLogin" id="submitBtnLogin" value="Submit" />
            <span class="loginMsg"><?php echo e($msg);?></span>
        </form>
      </section>
    </div>
  <script src="../JavaScript/hamburger_menu.js"></script>
</body>
</html>
