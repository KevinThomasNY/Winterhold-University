<?php
require __DIR__ . '/auth.php';

$home_pages = [
  'Student'    => './Student/student.php',
  'Faculty'    => './Faculty/faculty.php',
  'Admin'      => './Admin/admin.php',
  'Researcher' => './Researcher/researcher.php',
];
$msg = "";
if(isset($_POST['submitBtnLogin'])) {
  check_csrf();
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $row = db_run($db, 'select user.*, login.email, login.password from user
    inner join login on user.user_id = login.user_id
    where login.email = ?', [$username])->fetch(PDO::FETCH_ASSOC);

  // Unknown emails are checked against a throwaway hash, so they take as long as real ones
  $hash = $row['password'] ?? password_hash('no such account', PASSWORD_DEFAULT);
  if(password_verify($password, $hash) && $row && isset($home_pages[$row['user_type']])) {
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['sess_user_id']    = $row['user_id'];
    $_SESSION['sess_first_name'] = $row['first_name'];
    $_SESSION['sess_last_name']  = $row['last_name'];
    $_SESSION['sess_user_type']  = $row['user_type'];
    $_SESSION['sess_email']      = $row['email'];
    header('Location: ' . $home_pages[$row['user_type']]);
    exit;
  }
  $msg = "Invalid email or password!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Login</title>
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
        <h1>Login</h1>
        <form method="post">
          <?= csrf_field() ?>
          <label for="fname">Email address</label><br />
          <input type="email" id="username" name="username" required  /><br />
          <br />
          <label for="lname">Password</label><br />
          <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="off"
          /><br /><br />
          <a href="forgot.php">Forgot your password?</a><br />
          <br />
            <input type="submit" name="submitBtnLogin" id="submitBtnLogin" value="Submit" />
            <span class="loginMsg"><?php echo e($msg);?></span>
        </form>
      </section>
    </div>
  <script src="../JavaScript/hamburger_menu.js"></script>
</body>
</html>
