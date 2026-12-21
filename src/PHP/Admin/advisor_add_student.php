<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = attempt($db, fn () => db_run($db, 'insert into advisor (faculty_id, student_id, date_of_assignment) values (?, ?, ?)', [$_POST['faculty_id'] ?? 0, $_POST['id'] ?? 0, date('m/d/Y')]));
show_result($problems, 'Student Added Successfully...', 'advisors.php');
