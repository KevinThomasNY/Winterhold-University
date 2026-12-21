<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$students = db_all($db, 'select student.*, first_name, last_name from student
    inner join user on user.user_id = student.student_id where student_status = ?', [StudentStatus::ACTIVE]);

page_start('Student Holds', ['tables']);
heading('Add a Student Hold');
sortable_table([
    'Student ID' => 'student_id',
    'Name' => full_name(...),
    'Student Type' => 'student_type',
    'Add' => fn ($student) => link_to('Add Hold', 'addHold.php', ['id' => $student['student_id']], 'btn btn-primary', 'plus'),
], $students);
heading('Remove a Student Hold');
data_table([
    'Student ID' => 'student_id',
    'Name' => full_name(...),
    'Hold Type' => 'hold_type',
    'Date Added' => 'date_added',
    'Remove Hold' => fn ($hold) => post_button(
        'Remove Hold', 'dropHold.php', ['id' => $hold['student_id'], 'hold' => $hold['hold_type']], 'btn btn-danger', 'minus'
    ),
], student_holds($db));
page_end();
