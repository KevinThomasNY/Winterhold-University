<?php
// A professor's classes this semester and next. Needs $user_id and $back.
$columns = [
    'CRN' => 'crn',
    'Course Name' => 'course_name',
    'Course #' => 'course_id',
    'Course Credits' => 'course_credits',
    'Section' => 'section',
    'Class Info' => fn ($class) => link_to('Info', 'class_info.php', ['crn' => $class['crn']]),
    'View Students' => fn ($class) => link_to('View Students', 'view_faculty_students.php', ['id' => $class['crn']], 'btn btn-neutral', 'zoom'),
];

page_start('Faculty Schedule', ['alerts']);
foreach ([Term::CURRENT, Term::REGISTRATION] as $status) {
    heading('Schedule For ' . term_label(term($db, $status)));
    data_table($columns, professor_classes($db, $user_id, $status));
}
if (page_role() === Role::FACULTY) {
    $rank = db_value($db, 'select f_rank from faculty where faculty_id = ?', [$user_id]);
    empty_popup(
        professor_classes($db, $user_id, Term::CURRENT),
        'Warning!',
        $rank === Rank::CHAIR ? 'Department chairs do not have any classes.' : 'No classes are scheduled this semester.',
        'faculty.php'
    );
}
page_end($back);
