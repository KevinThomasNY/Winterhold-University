<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$crn_id = input_id('crn_id', 'id');
require_own_class($db, $crn_id);
$back = BackTo::TEACHING_SCHEDULE;
require __DIR__ . '/../pages/change_grade.php';
