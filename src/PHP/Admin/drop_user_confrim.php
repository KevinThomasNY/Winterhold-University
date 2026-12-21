<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$user_id = (int) ($_POST['id'] ?? 0);
if ($user_id === (int) $_SESSION['sess_user_id']) {
    deny(400, 'You cannot delete your own account.');
}
$problems = delete_user($db, $user_id);
show_result($problems, 'User Deleted Successfully...', 'view_all_users.php');
