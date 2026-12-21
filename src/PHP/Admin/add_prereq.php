<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$problems = attempt($db, fn () => db_insert($db, 'prerequite', [
    'course_id' => input('course_id'), 'prereq_id' => input('id'), 'minimum_grade' => PASSING_GRADE,
]));
show_result($problems, 'Prerequisite Added Successfully...', 'home_course_catolog.php');
