<?php
require __DIR__ . '/../auth.php';
require_role('Student');
require_post();

$problems = drop_student($db, $_SESSION['sess_user_id'], $_POST['crn'] ?? 0);
show_result($problems, 'Student Dropped From Class Successfully...', 'add_course_student.php');
