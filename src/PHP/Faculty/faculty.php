<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$links = [];
require __DIR__ . '/../pages/welcome.php';
