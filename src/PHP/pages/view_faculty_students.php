<?php
// Students in one class. Needs $crn_id and $back.
$columns = STUDENT_COLUMNS + ['Major' => 'major_name'];
if (page_role() === Role::FACULTY) {
    $columns += [
        'View Degree Audit' => fn ($student) => link_to('Degree Audit', 'view_degree_audit.php', ['id' => $student['student_id']], 'link-green'),
        'Attendance' => fn ($student) => link_to('Attendance', 'attendance.php', ['id' => $student['student_id'], 'crn' => $crn_id]),
    ];
}
$columns['Grade'] = fn ($student) => link_to(
    'Change Grade', 'change_grade.php', ['id' => $crn_id, 'student_id' => $student['student_id']], 'btn btn-neutral', 'edit'
);

page_start('Students in the Course');
heading('Students In ' . (find_class($db, $crn_id)['course_name'] ?? ''));
data_table($columns, class_students($db, $crn_id));
page_end($back);
