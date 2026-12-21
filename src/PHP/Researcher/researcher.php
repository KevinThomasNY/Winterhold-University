<?php
require __DIR__ . '/../auth.php';
require_role(Role::RESEARCHER);
$links = ['Winterhold Statistics' => 'stats.php'];
require __DIR__ . '/../pages/welcome.php';
