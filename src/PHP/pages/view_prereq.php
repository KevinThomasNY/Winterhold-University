<?php
// Prerequisites of one course.
$course_id = input('varname');
$prerequisites = prerequisites($db, $course_id);

page_start('Course Catalog', ['alerts']);
heading("Prerequisites for $course_id:");
data_table(PREREQUISITE_COLUMNS, $prerequisites);
empty_popup(
    $prerequisites, 'Warning!', "There are no prerequisites for $course_id", 'home_course_catolog.php', 'Take me back to course catolog!'
);
page_end(BackTo::COURSE_CATALOG);
