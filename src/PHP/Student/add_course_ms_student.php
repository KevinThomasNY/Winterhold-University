<?php
require __DIR__ . '/../auth.php';
require_role('Student');

$student_id = $_SESSION['sess_user_id'];

require __DIR__ . '/../pages/add_course_ms_student.php';
