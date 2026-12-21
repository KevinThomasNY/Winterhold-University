<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
require __DIR__ . '/../pages/home_master_schedule.php';
