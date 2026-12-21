<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();
?>
<!-- Update User Info -->
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Information</title>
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
$errorMsg = "";
# Get data to input
$user_id = $_POST['student_id'];
$first_name = filter_input(INPUT_POST, "first_name");
$last_name = filter_input(INPUT_POST, "last_name");
$email = filter_input(INPUT_POST, "email");
$password = $_POST['password'] ?? '';
$address = filter_input(INPUT_POST, "address");
$city = filter_input(INPUT_POST, "city");
$state = filter_input(INPUT_POST, "state");
$zip = filter_input(INPUT_POST, "zip");
$date_of_birth = filter_input(INPUT_POST, "date_of_birth");


    try{
    #Update user table in database
    $query = 'UPDATE user SET first_name = ?, last_name = ?, date_of_birth = ?, address = ?, city = ?, state = ?, zip = ? where user_id = ?;';
    $stmt = $db->prepare($query);
    $stmt->execute([$first_name, $last_name, $date_of_birth, $address, $city, $state, $zip, $user_id]);
    #A new password settles any reset request (matched on the old email, before it changes)
    if ($password !== '') {
        db_run($db, 'DELETE from forgot_pw where email_reset = (select email from login where user_id = ?)', [$user_id]);
    }
    #Update Login table in database
    db_run($db, 'UPDATE login SET email = ? where user_id = ?', [$email, $user_id]);
    #A blank password field means keep the current one
    if ($password !== '') {
        db_run($db, 'UPDATE login SET password = ? where user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $user_id]);
    }
    #Below is the Javascript success alert message
?> <script type="text/javascript">
    let timerInterval
    Swal.fire({
        title: 'Info Updated Successfully...',
        allowOutsideClick: false,
        icon: "success",
        html: 'I will close in <b></b> milliseconds.',
        timer: 2000,
        timerProgressBar: true,
        didOpen: () => {
            Swal.showLoading()
            const b = Swal.getHtmlContainer().querySelector('b')
            timerInterval = setInterval(() => {
                b.textContent = Swal.getTimerLeft()
            }, 100)
        },
        willClose: () => {
            clearInterval(timerInterval)
        }
    }).then((result) => {
        /* Read more about handling dismissals below */
        if (result.dismiss === Swal.DismissReason.timer) {
            console.log('I was closed by the timer')
        }
    }).then(function() {
        window.location = "view_all_users.php";
    })
    </script>
  <?php  
}

catch(PDOException $e) {
?> <script type="text/javascript">
    Swal.fire({
        icon: 'error',
        title: 'Error...',
        text: 'Invalid form inputs',
        allowOutsideClick: false,
        allowEscapeKey: false,
        confirmButtonText: 'Take me back to view students!',
    }).then(function() {
        window.location = "view_students.php";
    })
</script> <?php
}

?>


