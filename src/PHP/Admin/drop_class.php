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
    <title>Drop Class</title>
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
$crn = $_POST['id'];

try {
    $query = 'delete FROM class_section where crn = ?;';
    $stmt = $db->prepare($query);
    $stmt->execute([$crn]);
    $query = 'delete FROM faculty_history where crn = ?;';
    $stmt = $db->prepare($query);
    $stmt->execute([$crn]);
?> <script type="text/javascript">
    let timerInterval
    Swal.fire({
        title: 'Class Deleted Successfully...',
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
        window.location = "home_master_schedule.php";
    })
</script> <?php
    
}
catch(PDOException $e) {
?> <script type="text/javascript">
    Swal.fire({
        icon: 'error',
        title: 'Error...',
        text: 'Something Went Wrong',
        allowOutsideClick: false,
        allowEscapeKey: false,
        confirmButtonText: 'Take me back to Master Schedule!',
    }).then(function() {
        window.location = "home_master_scehdule.php";
    })
</script> <?php
}
?>