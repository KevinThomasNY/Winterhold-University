<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$crn_id = input_id('id');
$back = BackTo::FACULTY_LIST;
require __DIR__ . '/../pages/view_faculty_students.php';
