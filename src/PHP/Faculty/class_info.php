<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$back = BackTo::TEACHING_SCHEDULE;
require __DIR__ . '/../pages/class_info.php';
