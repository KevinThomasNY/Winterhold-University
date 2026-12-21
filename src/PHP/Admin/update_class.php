<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$crn = input_id('crn');
$problems = input('faculty_id') === ''
    ? null
    : update_class($db, $crn, input_id('faculty_id'), input('time_slot_id'), input('room'), input('seats'));
$class = find_class($db, $crn) ?? deny(Http::NOT_FOUND, 'This class does not exist.');
$enrolled = $class['available_seats'] - seats_left($db, $crn, $class['available_seats']);

page_start('Update Class');
heading("Update Class for {$class['course_name']}");
form_start(['crn' => $crn]);
// The current value comes first, so it is what the form shows
select_field('faculty_id', 'Change Professor:', [$class['faculty_id'] => full_name($class) . ' (Current Professor)'] + professor_options($db));
select_field('time_slot_id', 'Change Time/Day:', [$class['time_slot_id'] => time_slot_label($class) . ' (Current Time/Day)'] + time_slot_options(time_slots($db)));
select_field('room', 'Change Building/Room:', [$class['room_id'] => "{$class['room_id']} (Current Building/Room)"] + classroom_options($db));
input_field('seats', "Change Class Size ($enrolled enrolled):", ['type' => 'number', 'value' => $class['available_seats'], 'min' => 1, 'max' => MAX_CLASS_SEATS]);
form_end('Update');
form_result($problems, 'Class Updated!', 'Class was not updated!');
page_end(BackTo::MASTER_SCHEDULE);
