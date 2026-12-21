<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$course_id = input('id');
$prerequisites = prerequisites($db, $course_id);
// Only courses with a lower number can come before this one
$used = array_column($prerequisites, 'course_id');
$others = array_filter(course_list($db), fn ($course) => course_number($course['course_id']) < course_number($course_id)
    && !in_array($course['course_id'], $used, true));

page_start('Edit Prerequisites');
heading("Prerequisites for $course_id:");
data_table(PREREQUISITE_COLUMNS + [
    'Delete Prerequisites' => fn ($course) => post_button(
        'Delete Prerequisite', 'drop_prereq.php', ['prereq_id' => $course['course_id'], 'course_id' => $course_id], 'link-red'
    ),
], $prerequisites);
heading('Course Catalog');
data_table([
    'Course #' => 'course_id',
    'Course Name' => 'course_name',
    'Course Credits' => 'course_credits',
    'Department' => 'department_name',
    'Add Prerequisites' => fn ($course) => post_button('Add', 'add_prereq.php', ['id' => $course['course_id'], 'course_id' => $course_id], 'link-green'),
], $others);
page_end(BackTo::COURSE_CATALOG);
