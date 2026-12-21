<?php
// Change the major or minor of a student. Graduate students have no minor.
// Needs $student_id, $level, $next and $heading.
if (is_post()) {
    [$major_id, $minor_id] = [input_id('major_id'), $level === Level::UNDERGRADUATE ? input_id('minor_id') : 0];
    $problems = $major_id ? change_major($db, $student_id, $major_id) : [];
    if (!$problems && $minor_id) {
        $problems = change_minor($db, $student_id, $minor_id);
    }
    if ($problems) {
        deny(Http::BAD_REQUEST, implode(' ', $problems));
    }
    header("Location: $next");
    exit;
}

page_start($level === Level::GRADUATE ? 'Change Majors' : 'Change Majors / Minors');
heading($heading);
form_start(['student_id' => $student_id]);
select_field('major_id', 'Select The Major', [' - Select Major - '] + array_column(major_list($db, null, $level), 'major_name', 'major_id'));
if ($level === Level::UNDERGRADUATE) {
    select_field('minor_id', 'Select The Minor', [' - Select Minor - '] + array_column(minor_list($db), 'minor_name', 'minor_id'));
}
form_end();
page_end();
