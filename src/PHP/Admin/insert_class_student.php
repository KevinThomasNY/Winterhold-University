<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = register_student($db, $_POST['student_id'] ?? 0, $_POST['crn'] ?? 0);
show_result($problems, 'Class Added to Students Schedule Successfully...', 'view_students.php');
