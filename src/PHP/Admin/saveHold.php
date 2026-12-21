<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$user_id = input_id('user_id');
$problems = attempt(
    $db,
    fn () => db_insert($db, 'student_hold', ['student_id' => $user_id, 'hold_id' => input_id('hold_id'), 'date_added' => today()]),
    'You cannot add the same type of hold to a student'
);
show_result($problems, 'Hold Added Successfully...', $problems ? "addHold.php?id=$user_id" : 'student_hold.php');
