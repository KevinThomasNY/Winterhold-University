<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = delete_class($db, $_POST['id'] ?? 0);
show_result($problems, 'Class Deleted Successfully...', 'home_master_schedule.php');
