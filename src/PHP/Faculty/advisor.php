<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$students = advisees($db, signed_in('user_id'));

page_start('Advising', ['alerts']);
heading('Advising List');
data_table([
    'Student ID' => 'student_id',
    'Name' => full_name(...),
    'Major' => 'major_name',
    'Date Student Joined Advising List' => 'date_of_assignment',
    'View Degree Audit' => fn ($student) => link_to('Degree Audit', 'view_degree_audit.php', ['id' => $student['student_id']], 'link-green'),
], $students);
empty_popup($students, 'Warning!', 'You are not an Advisor.', 'faculty.php');
page_end();
