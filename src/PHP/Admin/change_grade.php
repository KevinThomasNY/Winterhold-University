<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$crn_id = input_id('crn_id', 'id');
$back = BackTo::FACULTY_LIST;
require __DIR__ . '/../pages/change_grade.php';
