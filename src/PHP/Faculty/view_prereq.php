<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
require __DIR__ . '/../pages/view_prereq.php';
