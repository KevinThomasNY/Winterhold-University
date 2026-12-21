<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$student_id = input_id('id');
require_own_student($db, $student_id);
$back = BackTo::TEACHING_SCHEDULE;
require __DIR__ . '/../pages/view_degree_audit.php';
