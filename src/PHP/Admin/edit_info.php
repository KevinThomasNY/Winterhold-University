<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$user = find_user($db, input_id('user_id')) ?? deny(Http::NOT_FOUND, 'User not found.');

page_start('Edit Student Info');
heading("Edit {$user['first_name']}'s Info");
form_start([], 'update_info.php');
line_field('student_id', 'User ID', ['value' => $user['user_id'], 'readonly' => true]);
line_field('email', 'Email address', ['type' => 'email', 'value' => $user['email']]);
line_field('password', 'New password (leave empty to keep the current one)', ['type' => 'password', 'autocomplete' => 'new-password', 'required' => false]);
user_fields($user);
form_end();
page_end(BackTo::STUDENT_LIST);
