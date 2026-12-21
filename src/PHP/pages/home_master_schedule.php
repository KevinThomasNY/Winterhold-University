<?php
// Master schedule, filtered by semester and department. Opens on the current semester.
$current = term($db, Term::CURRENT);
$semesters = [$current['semester_id'] => $current] + array_column(semester_list($db), null, 'semester_id');
$semester_id = input('semester_name') ?: $current['semester_id'];

page_start('Master Schedule', ['tables']);
form_start();
select_field('semester_name', 'Select Semester:', array_map(term_label(...), $semesters), $semester_id);
department_field($db);
form_end();
heading('Master Schedule ' . term_label($semesters[$semester_id] ?? $current));
sortable_table(class_columns() + [
    'Semester' => term_short_label(...),
    // Free seats only matter for the current and the registration semester
    'Avaliable Seats' => fn ($class) => $class['term_status'] === Term::PAST ? 'No Seats Available' : seats_left($db, $class['crn'], $class['available_seats']),
], class_list($db, $semester_id, chosen_department()));
page_end(page_role() === Role::ADMIN ? BackTo::UPDATE_SCHEDULE : []);
