<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$problems = attempt($db, fn () => db_insert($db, 'advisor', [
    'faculty_id' => input_id('faculty_id'), 'student_id' => input_id('id'), 'date_of_assignment' => today(),
]));
show_result($problems, 'Student Added Successfully...', 'advisors.php');
