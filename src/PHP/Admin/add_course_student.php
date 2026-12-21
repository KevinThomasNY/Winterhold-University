<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$student_id = $_POST['user_id'] ?? 0;

require __DIR__ . '/../pages/add_course_student.php';
