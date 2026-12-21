<?php
// A student's classes this semester and next, with buttons to add and drop.
// Needs $student_id.
$class = ['CRN' => 'crn', 'Course Name' => 'course_name', 'Course #' => 'course_id', 'Professor' => full_name(...)];
$time = ['Day' => fn ($class) => day_names($class['day_id']), 'Start Time' => 'period_start', 'End Time' => 'period_end'];
$place = ['Building Name' => 'building_name', 'Room Number' => 'room_number'];
$info = ['Class Info' => fn ($class) => link_to('Info', 'class_info.php', ['crn' => $class['crn']])];
$drop = ['Drop Class' => fn ($class) => post_button('Drop Class', 'drop_class_student.php', ['crn' => $class['crn'], 'id' => $student_id], 'link-red')];
$next = term_label(term($db, Term::REGISTRATION));

page_start('ADD/Drop Student Class');
heading(term_label(term($db, Term::CURRENT)) . ' Schedule');
data_table($class + (page_role() === Role::STUDENT ? $info : $time) + $place, student_classes($db, $student_id, Term::CURRENT));
?>
        <p class="m-8"><?= link_to("Add Class For $next", 'add_course_ms_student.php', ['id' => $student_id], 'text-white bg-green-700 hover:bg-green-800 font-medium rounded-lg text-sm px-5 py-2.5', 'plus') ?></p>
<?php
heading("$next Schedule");
data_table($class + $time + $place + $drop, student_classes($db, $student_id, Term::REGISTRATION));
page_end();
