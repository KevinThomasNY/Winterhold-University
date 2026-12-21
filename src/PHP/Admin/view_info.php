<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$student = find_student($db, input_id('user_id'));
$undergraduate = $student['student_type'] === Level::UNDERGRADUATE;

page_start('Student Info');
heading("{$student['first_name']}'s Advisor(s):");
data_table([
    "Advisor's ID" => 'faculty_id',
    "Advisor's First Name" => 'first_name',
    "Advisor's Last Name" => 'last_name',
    "Advisor's Department" => 'department_name',
    'Date Of Assignment' => 'date_of_assignment',
], student_advisors($db, $student['student_id']));
heading("{$student['first_name']}'s Info");
data_table([
    'Student id' => 'student_id',
    'Name' => full_name(...),
    'Email' => 'email',
    'Student Type' => 'student_type',
    'Status' => 'study_load',
] + ($undergraduate ? ['Year' => 'student_year'] : []) + ['Major' => 'major_name'] + ADDRESS_COLUMNS + [
    'Edit Info' => fn ($student) => post_button('Edit', 'edit_info.php', ['user_id' => $student['student_id']]),
], [$student]);
page_end(BackTo::STUDENT_LIST);
