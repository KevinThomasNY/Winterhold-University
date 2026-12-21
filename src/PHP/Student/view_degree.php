<?php
require __DIR__ . '/../auth.php';
require_role('Student');

$student_id = $_SESSION['sess_user_id'];
$back = [];

require __DIR__ . '/../pages/view_degree_audit.php';
