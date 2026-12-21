<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$crn_id = $_GET['id'] ?? 0;
$back = ['Go Back To View Faculty' => 'view_faculty.php'];

require __DIR__ . '/../pages/view_faculty_students.php';
