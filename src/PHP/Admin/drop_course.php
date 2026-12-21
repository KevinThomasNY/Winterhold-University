<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = delete_course($db, $_POST['id'] ?? '');
show_result($problems, 'Course Deleted Successfully...', 'home_course_catolog.php');
