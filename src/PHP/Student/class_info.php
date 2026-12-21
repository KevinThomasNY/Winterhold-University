<?php
require __DIR__ . '/../auth.php';
require_role('Student');

$back = ['Go Back to View Schedule' => 'add_course_student.php'];

require __DIR__ . '/../pages/class_info.php';
