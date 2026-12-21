<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);
$back = BackTo::STUDENT_SCHEDULE;
require __DIR__ . '/../pages/class_info.php';
