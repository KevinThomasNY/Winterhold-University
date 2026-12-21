<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$crn_id = input_id('id');
require_own_class($db, $crn_id);
$back = BackTo::TEACHING_SCHEDULE;
require __DIR__ . '/../pages/view_faculty_students.php';
