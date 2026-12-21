<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
show_result(delete_course($db, input('id')), 'Course Deleted Successfully...', 'home_course_catolog.php');
