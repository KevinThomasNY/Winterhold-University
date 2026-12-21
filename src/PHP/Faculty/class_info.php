<?php
require __DIR__ . '/../auth.php';
require_role('Faculty');

$back = ['Go Back to View Schedule' => 'faculty_schedule.php'];

require __DIR__ . '/../pages/class_info.php';
