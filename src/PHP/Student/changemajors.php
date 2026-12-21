<?php
require __DIR__ . '/../auth.php';
require_role('Student');

$student_id = $_SESSION['sess_user_id'];
$next = 'view_degree.php';
$heading = 'Change Major';

require __DIR__ . '/../pages/changemajors.php';
