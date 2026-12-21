<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$problems = create_user($db, $_POST);
show_result($problems, 'User Added Successfully...', $problems ? 'add_user.php' : 'view_all_users.php');
