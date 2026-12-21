<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);
require_post();
$problems = drop_student($db, signed_in('user_id'), input_id('crn'));
show_result($problems, 'Student Dropped From Class Successfully...', 'add_course_student.php');
