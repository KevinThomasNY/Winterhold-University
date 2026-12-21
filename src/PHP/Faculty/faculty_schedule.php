<?php
require __DIR__ . '/../auth.php';
require_role('Faculty');

$user_id = $_SESSION['sess_user_id'];
$back = [];

require __DIR__ . '/../pages/faculty_schedule.php';
