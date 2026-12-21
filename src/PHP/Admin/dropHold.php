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
    <title>Drop Hold</title>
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
$hold_type = trim($_POST['hold']);

try {
	$query = 'delete student_hold from student_hold
	inner join hold on hold.hold_id = student_hold.hold_id
	where student_hold.student_id = ? and hold.hold_type = ?;';
	$stmt = $db->prepare($query); 
	$stmt->execute([$user_id, $hold_type]);
			?> <script type="text/javascript">
    let timerInterval
    Swal.fire({
        title: 'Hold Removed Successfully...',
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
        window.location = "student_hold.php";
    })
</script> <?php

	
} catch (PDOException $e) {
	error_log($e->getMessage());
	echo 'Something went wrong. Please try again.';
}
?>