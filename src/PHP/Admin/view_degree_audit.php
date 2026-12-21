<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$student_id = input_id('student_id');
$back = BackTo::STUDENT_LIST;
require __DIR__ . '/../pages/view_degree_audit.php';
