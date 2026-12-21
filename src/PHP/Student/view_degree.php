<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);
$student_id = signed_in('user_id');
$back = [];
require __DIR__ . '/../pages/view_degree_audit.php';
