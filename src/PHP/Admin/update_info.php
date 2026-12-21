<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$problems = update_user($db, input_id('student_id'), $_POST);
show_result($problems, 'Info Updated Successfully...', $problems ? 'view_students.php' : 'view_all_users.php');
