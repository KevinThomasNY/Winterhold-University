<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$user_id = $_POST['student_id'] ?? 0;
$password = $_POST['password'] ?? '';
$user = array_map(fn ($field) => $_POST[$field] ?? null, ['first_name', 'last_name', 'date_of_birth', 'address', 'city', 'state', 'zip']);

$problems = attempt($db, function () use ($db, $user_id, $password, $user) {
    db_run($db, 'update user set first_name = ?, last_name = ?, date_of_birth = ?, address = ?, city = ?, state = ?, zip = ? where user_id = ?', [...$user, $user_id]);
    // A blank password field means keep the current one.
    if ($password !== '') {
        // A new password settles any reset request (matched on the old email, before it changes).
        db_run($db, 'delete from forgot_pw where email_reset = (select email from login where user_id = ?)', [$user_id]);
        db_run($db, 'update login set password = ? where user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $user_id]);
    }
    db_run($db, 'update login set email = ? where user_id = ?', [$_POST['email'] ?? null, $user_id]);
}, 'Invalid form inputs');
show_result($problems, 'Info Updated Successfully...', $problems ? 'view_students.php' : 'view_all_users.php');
