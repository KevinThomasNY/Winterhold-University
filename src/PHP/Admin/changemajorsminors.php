<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$student_id = input_id('student_id');
$level = Level::UNDERGRADUATE;
$next = 'view_students.php';
$heading = 'Change Major OR Change Minor For Undergraduate Student';
require __DIR__ . '/../pages/change_program.php';
