<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$crn_id = $_POST['crn_id'] ?? $_GET['id'] ?? 0;
$back = ['Go Back To View Faculty' => 'view_faculty.php'];

require __DIR__ . '/../pages/change_grade.php';
