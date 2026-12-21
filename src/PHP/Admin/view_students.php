<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
// Current students by default. Past students stay on file, so the list comes in pages.
const CHOICES = [
    'type' => ['Student type', [ALL, ...Level::ALL]],
    'status' => ['Status', [...StudentStatus::ALL, ALL]],
];
$filters = list_filters(CHOICES);
[$where, $values] = name_search($filters['q']);
foreach (['type' => 'student.student_type = ?', 'status' => 'student.student_status = ?'] as $filter => $condition) {
    if ($filters[$filter] !== ALL) {
        $where[] = $condition;
        $values[] = $filters[$filter];
    }
}
$list = people_page($db, 'student.*, first_name, last_name, major_name', 'student
    inner join user on user.user_id = student.student_id
    inner join student_major on student_major.student_id = student.student_id
    inner join major on major.major_id = student_major.major_id', $where, $values, page_number());
$change_page = [Level::UNDERGRADUATE => 'changemajorsminors.php', Level::GRADUATE => 'changemajors.php'];

page_start('View Students');
heading('Students');
people_table($list, [
    'Student ID' => 'student_id',
    'Name' => full_name(...),
    'Student Type' => 'student_type',
    'Major' => 'major_name',
    'Status' => fn ($student) => trim("{$student['student_status']} {$student['status_date']}"),
    'Schedule' => fn ($student) => post_button('Schedule', 'add_course_student.php', ['user_id' => $student['student_id']]),
    'Info' => fn ($student) => post_button('View Info', 'view_info.php', ['user_id' => $student['student_id']]),
    'Transcript' => fn ($student) => post_button('View Transcript', 'view_transcript.php', ['student_id' => $student['student_id']]),
    'Majors/Minors' => fn ($student) => link_to('Change', $change_page[$student['student_type']], ['student_id' => $student['student_id']]),
    'Degree Audit' => fn ($student) => post_button('View Degree Audit', 'view_degree_audit.php', ['student_id' => $student['student_id']]),
], $filters, CHOICES);
page_end();
