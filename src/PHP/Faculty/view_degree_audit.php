<?php
require __DIR__ . '/../auth.php';
require_role('Faculty');

$student_id = $_GET['id'] ?? 0;
require_own_student($db, $student_id);
$back = ['Go Back to View Schedule' => 'faculty_schedule.php'];

require __DIR__ . '/../pages/view_degree_audit.php';
