<?php
require __DIR__ . '/../auth.php';
require_role('Student');
require_post();

$problems = register_student($db, $_SESSION['sess_user_id'], $_POST['crn'] ?? 0);
show_result($problems, 'Class Added to Students Schedule Successfully...', 'add_course_student.php');
