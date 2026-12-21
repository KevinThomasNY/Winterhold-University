<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$user_id = input_id('id');
if ($user_id === signed_in('user_id')) {
    deny(Http::BAD_REQUEST, 'You cannot delete your own account.');
}
show_result(delete_user($db, $user_id), 'User Deleted Successfully...', 'view_all_users.php');
