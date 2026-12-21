<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);
$holds = student_holds($db, signed_in('user_id'));

page_start('Student Holds', ['alerts']);
heading('Student Hold');
data_table([
    'Student ID' => 'student_id',
    'Name' => full_name(...),
    'Student Type' => 'student_type',
    'Hold Type' => 'hold_type',
    'Date Hold Assigned' => 'date_added',
], $holds);
empty_popup($holds, 'No Hold!', 'You do not have a hold on your account.', 'student.php');
page_end();
