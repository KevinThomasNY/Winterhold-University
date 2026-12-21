<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$holds = db_all($db, 'select * from hold');

page_start('Add a Student Hold');
form_start(['user_id' => input_id('id')], 'saveHold.php');
select_field('hold_id', 'Select Hold Type', array_column($holds, 'hold_type', 'hold_id'), null, 'Select Hold');
form_end('Add Hold +');
page_end(BackTo::HOLDS);
