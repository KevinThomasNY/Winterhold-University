<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
show_result(drop_student($db, input_id('id'), input_id('crn')), 'Student Dropped From Class Successfully...', 'view_students.php');
