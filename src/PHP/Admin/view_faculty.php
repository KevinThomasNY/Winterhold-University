<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
page_start('View Faculty');
department_filter($db);
heading('Faculty');
data_table([
    'Faculty ID' => 'user_id',
    'First Name' => 'first_name',
    'Last Name' => 'last_name',
    'Department' => 'department_name',
] + ADDRESS_COLUMNS + [
    'Schedule' => fn ($professor) => link_to('View Schedule', 'faculty_schedule.php', ['id' => $professor['user_id']], 'btn btn-neutral', 'zoom'),
], professor_list($db, chosen_department()));
page_end();
