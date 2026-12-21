<?php
require __DIR__ . '/../auth.php';
require_role(Role::FACULTY);
$student_id = input_id('student_id', 'id');
$crn_id = input_id('crn_id', 'crn');
$date = date(ATTENDANCE_DATE);
require_own_class($db, $crn_id);
$student = find_class_student($db, $crn_id, $student_id);

if (is_post()) {
    $attendance = input('attendance');
    if (!in_array($attendance, Attendance::ALL, true)) {
        deny(Http::BAD_REQUEST, 'Attendance must be ' . implode(' or ', Attendance::ALL) . '.');
    }
    $problems = attempt(
        $db,
        fn () => db_insert($db, 'attendance', ['student_id' => $student_id, 'crn' => $crn_id, 'record' => $attendance, 'todays_date' => $date]),
        'You already assigned attendance for this student today.'
    );
    show_result($problems, 'Attendance Added Successfully...', 'faculty_schedule.php');
}
$records = db_all($db, 'select * from attendance inner join user on user.user_id = attendance.student_id
    where crn = ? and student_id = ?', [$crn_id, $student_id]);
[$select, $button] = select_form('attendance', same_labels(Attendance::ALL), ['student_id' => $student_id, 'crn_id' => $crn_id]);

page_start('Attendance');
heading("Add {$student['first_name']}'s Attendance for $date");
data_table(STUDENT_COLUMNS + ["Update Attendance For $date" => fn () => $select, 'Click to Submit' => fn () => $button], [$student]);
heading('Attendance Record');
data_table(STUDENT_COLUMNS + ['Date' => 'todays_date', 'Record' => 'record'], $records);
page_end(BackTo::TEACHING_SCHEDULE);
