<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$user_id = signed_in('user_id');
$back = [];
require __DIR__ . '/../pages/faculty_schedule.php';
