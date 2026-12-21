<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
$problems = attempt($db, fn () => db_run($db, 'delete student_hold from student_hold
    inner join hold on hold.hold_id = student_hold.hold_id
    where student_hold.student_id = ? and hold.hold_type = ?', [input_id('id'), input('hold')]));
show_result($problems, 'Hold Removed Successfully...', 'student_hold.php');
