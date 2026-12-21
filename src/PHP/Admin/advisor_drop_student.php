<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$problems = attempt($db, fn () => db_run($db, 'delete from advisor where faculty_id = ? and student_id = ?', [input_id('faculty_id'), input_id('id')]));
show_result($problems, 'Student Removed Successfully...', 'advisors.php');
