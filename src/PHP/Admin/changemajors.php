<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$student_id = $_POST['student_id'] ?? $_GET['student_id'] ?? 0;
$next = 'view_students.php';
$heading = 'Change Major For Graduate Student';

require __DIR__ . '/../pages/changemajors.php';
