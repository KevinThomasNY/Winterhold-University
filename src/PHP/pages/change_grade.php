<?php
// Change one student's grade in a class. Needs $crn_id and $back.
$student_id = input_id('student_id');
if (is_post()) {
    $grade = input('grades');
    if (!isset(GRADE_POINTS[$grade])) {
        deny(Http::BAD_REQUEST, 'That is not a valid grade.');
    }
    db_run($db, 'update student_history set grade = ? where student_id = ? and crn = ?', [$grade, $student_id, $crn_id]);
    show_result([], 'Grade Updated Successfully...', reset($back));
}
$student = find_class_student($db, $crn_id, $student_id);
[$select, $button] = select_form('grades', same_labels(array_keys(GRADE_POINTS)), ['student_id' => $student_id, 'crn_id' => $crn_id]);

page_start('Change Grade');
heading("Change {$student['first_name']}'s Grade (Warning GPA Not Updated until Gradding Deadline is over)");
data_table(STUDENT_COLUMNS + [
    'Current Grade In The Semester' => 'grade',
    'Update Grade' => fn () => $select,
    'Confrim Grade Update' => fn () => $button,
], [$student]);
page_end($back);
