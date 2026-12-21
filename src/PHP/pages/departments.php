<?php
// Departments, with their office and staff.
$departments = db_all($db, 'select * from department
    inner join room on department.room_id = room.room_id
    inner join building on room.building_id = building.building_id
    order by department_name');

page_start('Departments');
heading('Departments');
data_table([
    'Department Name' => 'department_name',
    'Building' => 'building_name',
    'Room #' => 'room_number',
    'Email' => 'email',
    'Phone #' => 'phone_number',
    'Chair' => 'chair_name',
    'Secretary' => 'secretary',
], $departments);
page_end();
