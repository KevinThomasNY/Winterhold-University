<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drop Confrim</title>
      <link
      rel="shortcut icon"
      type="image/png"
      href="../../resources/images/favicon.png"
    />
    <link rel="stylesheet" href="../../css/home.css">
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
</body>

</html> <?php 
$user_id = trim($_POST['id']);
if ((int) $user_id === (int) $_SESSION['sess_user_id']) {
    deny(400, 'You cannot delete your own account.');
}

try {
    $query = 'delete from user where user_id = ?';
	$stmt = $db->prepare($query); 
	$stmt->execute([$user_id]);
	
    header('location:./view_all_users.php');

	
} catch (PDOException $e) {
	error_log($e->getMessage());
	echo 'Something went wrong. Please try again.';
}
?>