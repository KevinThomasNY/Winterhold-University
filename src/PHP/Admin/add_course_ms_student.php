<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$student_id = input_id('student_id', 'id');
require __DIR__ . '/../pages/add_course_ms_student.php';
