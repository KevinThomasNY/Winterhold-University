<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
require_post();

$user_id = $_POST['user_id'] ?? 0;
$problems = attempt(
    $db,
    fn () => db_run($db, 'insert into student_hold (student_id, hold_id, date_added) values (?, ?, ?)', [$user_id, $_POST['hold_id'] ?? 0, date('m/d/Y')]),
    'You cannot add the same type of hold to a student'
);
show_result($problems, 'Hold Added Successfully...', $problems ? 'addHold.php?id=' . urlencode($user_id) : 'student_hold.php');
