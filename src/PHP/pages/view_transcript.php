<?php
// Transcript. Needs $student_id and $back.
$student = find_student($db, $student_id);
$record = academic_record($db, $student_id);

page_start('Transcript');
info_card('Student Information', student_summary($student, $record) + minor_summary($student));
heading(full_name($student) . "'s Transcript");
data_table(TRANSCRIPT_COLUMNS + ['Semester' => term_short_label(...)], student_classes($db, $student_id, Term::PAST));
page_end($back);
