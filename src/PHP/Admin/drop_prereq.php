<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = attempt($db, fn () => db_run($db, 'delete from prerequite where course_id = ? and prereq_id = ?', [$_POST['course_id'] ?? '', $_POST['prereq_id'] ?? '']));
show_result($problems, 'Prerequisite Deleted Successfully...', 'home_course_catolog.php');
