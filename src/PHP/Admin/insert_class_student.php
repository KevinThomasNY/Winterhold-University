<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
show_result(register_student($db, input_id('student_id'), input_id('crn')), 'Class Added to Students Schedule Successfully...', 'view_students.php');
