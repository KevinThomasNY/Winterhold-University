<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$student_id = $_POST['student_id'] ?? $_GET['id'] ?? 0;

require __DIR__ . '/../pages/add_course_ms_student.php';
