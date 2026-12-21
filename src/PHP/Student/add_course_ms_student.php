<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);
$student_id = signed_in('user_id');
require __DIR__ . '/../pages/add_course_ms_student.php';
