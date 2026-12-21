<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$links = ['Winterhold Statistics' => 'stats.php', 'PW: Reset' => 'password.php'];
require __DIR__ . '/../pages/welcome.php';
