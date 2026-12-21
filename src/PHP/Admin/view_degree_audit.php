<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$student_id = $_POST['student_id'] ?? 0;
$back = ['Go Back To View Students' => 'view_students.php'];

require __DIR__ . '/../pages/view_degree_audit.php';
