<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

// Asks first. "Yes" posts to drop_user_confrim.php, "Cancel" goes back to the list.
page_head('Drop User', ['alerts'], false);
?>

<body>
    <form id="delete-user" method="post" action="drop_user_confrim.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($_GET['id'] ?? '') ?>"></form>
    <script type="text/javascript">
Swal.fire({
  title: 'Are you sure you want to delete this user?',
  text: "You won't be able to revert this!",
  icon: 'warning',
  showCancelButton: true,
  confirmButtonColor: '#3085d6',
  cancelButtonColor: '#d33',
  confirmButtonText: 'Yes, delete it!'
}).then((result) => {
  if (result.isConfirmed) {
    document.getElementById('delete-user').submit();
  }
  else{
          Swal.fire(
      'No Changes!',
      'User was not deleted.',
      'error'
    ).then(function() {
        window.location = "view_all_users.php";
    })
  }
})
</script>
</body>

</html>
