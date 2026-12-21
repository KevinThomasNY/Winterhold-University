<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = drop_student($db, $_POST['id'] ?? 0, $_POST['crn'] ?? 0);
show_result($problems, 'Student Dropped From Class Successfully...', 'view_students.php');
