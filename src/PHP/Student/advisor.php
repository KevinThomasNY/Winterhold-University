<?php
require __DIR__ . '/../auth.php';
require_role(Role::STUDENT);

page_start('Advisor');
heading('Advisor');
data_table([
    "Advisor's Name" => full_name(...),
    'Date Assigned' => 'date_of_assignment',
    "Advisor's Department:" => 'department_name',
], student_advisors($db, signed_in('user_id')));
page_end();
