<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);
$student_id = signed_in('user_id');
$level = Level::UNDERGRADUATE;
$next = 'view_degree.php';
$heading = 'Change Major OR Change Minor';
require __DIR__ . '/../pages/change_program.php';
