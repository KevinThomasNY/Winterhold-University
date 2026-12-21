<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$student_id = input_id('user_id');
require __DIR__ . '/../pages/add_course_student.php';
