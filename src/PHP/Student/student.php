<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);
$links = [];
require __DIR__ . '/../pages/welcome.php';
