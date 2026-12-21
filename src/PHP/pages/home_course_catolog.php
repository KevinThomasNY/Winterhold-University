<?php
// Course catalog. Admins can also edit prerequisites and delete courses.
$columns = [
    'Course #' => 'course_id',
    'Course Name' => fn ($course) => new Html('<div class="whitespace-normal" style="min-width: 20rem">' . e($course['course_name'])
        . '<p class="mt-1 font-normal text-gray-500">' . e($course['course_description']) . '</p></div>'),
    'Course Credits' => 'course_credits',
    'Department' => 'department_name',
    'Prerequisite' => fn ($course) => link_to('View Prerequisites', 'view_prereq.php', ['varname' => $course['course_id']]),
];
if (page_role() === Role::ADMIN) {
    $columns += [
        'Edit Prerequisite' => fn ($course) => link_to('Edit', 'edit_prereq.php', ['id' => $course['course_id']], 'link-green'),
        'Delete' => fn ($course) => post_button('Delete Course', 'drop_course.php', ['id' => $course['course_id']], 'link-red'),
    ];
}

page_start('Course Catalog');
department_filter($db);
heading('Course Catalog');
data_table($columns, course_list($db, chosen_department()));
page_end();
