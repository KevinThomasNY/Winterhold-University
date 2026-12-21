<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$back = ['Go Back To View Faculty' => 'view_faculty.php'];

require __DIR__ . '/../pages/class_info.php';
