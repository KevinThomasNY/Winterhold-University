<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
require __DIR__ . '/../pages/academic_calendar.php';
