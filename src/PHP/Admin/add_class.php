<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
// Two steps: the course and professor first, then one of the times that professor has left.
$course_name = input('course_name');
$faculty_id = input_id('faculty_id');
$problems = input('time_slot_id') === ''
    ? null
    : add_class($db, $course_name, $faculty_id, input('time_slot_id'), input('room'), input('seats'));
$courses = array_map(fn ($course) => "{$course['course_name']} (Course# {$course['course_id']})", array_column(db_all($db, 'select * from course order by course_id'), null, 'course_name'));

page_start('Add Class');
heading('Add Class');
form_start();
select_field('course_name', 'Select Course:', $courses, null, '-- select a Course --');
select_field('faculty_id', 'Select Professor:', professor_options($db), null, '-- select a Professor --');
form_end();

if ($course_name !== '') {
    $teaching = scheduled_classes($db, 'faculty_id', $faculty_id);
    $limit = teaching_limit($db, $faculty_id);
    $full = count($teaching) >= $limit;
    ?>
        <p class="mx-8 text-white">
            <?= e("Course selected: $course_name") ?><br>
            <?= e('This Professor is teaching ' . count($teaching) . " of $limit classes in " . term_label(term($db, Term::REGISTRATION))) ?><br>
            <?= $full ? "This Professor's schedule is currently full. Select another professor." : 'Below are the available times for this professor' ?>

        </p>
    <?php
    if (!$full) {
        $free = array_filter(time_slots($db), fn ($slot) => !clashing_class($db, $slot['time_slot_id'], $teaching));
        form_start(['faculty_id' => $faculty_id, 'course_name' => $course_name]);
        select_field('time_slot_id', 'Available Time Slots for selected professor:', time_slot_options($free), null, '-- select Day & Time --');
        select_field('room', 'Select Building & Room:', classroom_options($db), null, '-- select Building & Room --');
        input_field('seats', 'Enter Seats Available:', ['type' => 'number', 'min' => 1, 'max' => MAX_CLASS_SEATS]);
        form_end();
    }
}
form_result($problems, 'Class Added!', 'Class was not added!');
page_end(BackTo::MASTER_SCHEDULE);
