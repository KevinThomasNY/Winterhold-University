<?php
require __DIR__ . '/../auth.php';
require_role('Faculty');

$crn_id = $_POST['crn_id'] ?? $_GET['id'] ?? 0;
require_own_class($db, $crn_id);
$back = ['Go Back to View Schedule' => 'faculty_schedule.php'];

require __DIR__ . '/../pages/change_grade.php';
