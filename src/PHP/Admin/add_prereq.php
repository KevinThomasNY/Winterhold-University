<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = attempt($db, fn () => db_run($db, "insert into prerequite (course_id, prereq_id, minimum_grade) values (?, ?, 'C')", [$_POST['course_id'] ?? '', $_POST['id'] ?? '']));
show_result($problems, 'Prerequisite Added Successfully...', 'home_course_catolog.php');
