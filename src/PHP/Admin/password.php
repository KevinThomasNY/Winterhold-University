<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$users = db_all($db, 'select user.*, email from forgot_pw
    inner join login on login.email = forgot_pw.email_reset
    inner join user on user.user_id = login.user_id');

page_start('PW Reset');
heading('Users in this table need their password reset');
data_table(['ID' => 'user_id', 'Name' => full_name(...), 'Email' => 'email'], $users);
page_end();
