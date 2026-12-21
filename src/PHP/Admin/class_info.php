<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$back = BackTo::FACULTY_LIST;
require __DIR__ . '/../pages/class_info.php';
