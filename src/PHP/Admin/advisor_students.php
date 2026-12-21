<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$faculty_id = input_id('user_id');
$advisor = db_row($db, 'select first_name, last_name, department.* from user
    inner join department_faculty on department_faculty.faculty_id = user.user_id
    inner join department on department.department_id = department_faculty.department_id
    where user_id = ?', [$faculty_id]) ?? deny(Http::NOT_FOUND, 'Advisor not found.');
$name = full_name($advisor);
$advisees = advisees($db, $faculty_id);
$others = db_all($db, 'select student.*, first_name, last_name, major_name from student
    inner join user on user.user_id = student.student_id
    inner join student_major on student_major.student_id = student.student_id
    inner join major on major.major_id = student_major.major_id
    where student_status = ? and major.department_id = ?
    and student.student_id not in (select student_id from advisor where faculty_id = ?)', [StudentStatus::ACTIVE, $advisor['department_id'], $faculty_id]);
// The button at the end of each row
$button = fn (string $label, string $action, string $style, string $icon) => fn ($student) => post_button(
    $label, $action, ['id' => $student['student_id'], 'faculty_id' => $faculty_id], "btn $style", $icon
);

page_start("Advisor's Students", ['tables']);
heading("$name is Advising " . count($advisees) . ' Students');
data_table(STUDENT_COLUMNS + [
    'Major Name' => 'major_name',
    'Student Type' => 'student_type',
    'Date of Assignment' => 'date_of_assignment',
    'Remove Student' => $button('Remove', 'advisor_drop_student.php', 'btn-danger', 'minus'),
], $advisees);
heading("Select a Student from Department: {$advisor['department_name']} to add to $name's Advising List");
sortable_table(STUDENT_COLUMNS + [
    'Student Type' => 'student_type',
    'Major' => 'major_name',
    'Add Student' => $button('Add Student', 'advisor_add_student.php', 'btn-primary', 'plus'),
], $others);
page_end();
