// Asks before a user is deleted. "Yes" sends the form, "Cancel" goes back to the list.
Swal.fire({
  title: "Are you sure you want to delete this user?",
  text: "You won't be able to revert this!",
  icon: "warning",
  showCancelButton: true,
  confirmButtonColor: "#3085d6",
  cancelButtonColor: "#d33",
  confirmButtonText: "Yes, delete it!",
}).then((result) => {
  if (result.isConfirmed) {
    document.getElementById("delete-user").submit();
    return;
  }
  Swal.fire("No Changes!", "User was not deleted.", "error").then(() => {
    window.location = "view_all_users.php";
  });
});
