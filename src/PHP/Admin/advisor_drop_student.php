<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$problems = attempt($db, fn () => db_run($db, 'delete from advisor where faculty_id = ? and student_id = ?', [$_POST['faculty_id'] ?? 0, $_POST['id'] ?? 0]));
show_result($problems, 'Student Removed Successfully...', 'advisors.php');
