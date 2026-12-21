<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$user_id = input_id('id');
$back = BackTo::FACULTY_LIST;
require __DIR__ . '/../pages/faculty_schedule.php';
