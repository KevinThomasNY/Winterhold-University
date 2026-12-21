<?php
// Degree audit: GPA, courses taken, in progress and still required. Needs $student_id and $back.
$student = find_student($db, $student_id);
$first_name = $student['first_name'];
$record = academic_record($db, $student_id);
$current = student_classes($db, $student_id, Term::CURRENT);
$in_progress = array_column($current, 'course_id');
$programs = [$student['major_name'] => program_requirements($db, 'major', $student['major_id'])];
if ($student['minor_id'] !== null) {
    $programs[$student['minor_name']] = program_requirements($db, 'minor', $student['minor_id']);
}
$credits = fn (array $courses): int => array_sum(array_column($courses, 'course_credits'));

page_start('Degree Audit');
info_card('Student Information', student_summary($student, $record) + [
    'Current Completed Credits' => $record['credits'],
    'Credits Needed For The Degree' => $student['number_of_credits'],
    'Major Total Required Credits' => $credits($programs[$student['major_name']]),
] + minor_summary($student) + ($student['minor_id'] === null ? [] : ['Minor Total Credits' => $credits($programs[$student['minor_name']])]));

heading("$first_name's Transcript");
data_table(TRANSCRIPT_COLUMNS + ['Semester' => term_short_label(...)], student_classes($db, $student_id, Term::PAST));

heading("Current Courses $first_name is Taking");
data_table([
    'CRN' => 'crn',
    'Course Name' => 'course_name',
    'Course #' => 'course_id',
    'Semester' => term_short_label(...),
    'Grade So Far In Course (GPA Not Calculated until gradding deadline)' => 'grade',
], $current);

foreach ($programs as $program => $courses) {
    heading("Courses Requirements for $program");
    data_table([
        'Course Name' => 'course_name',
        'Course #' => 'course_id',
        'Course Credits' => 'course_credits',
        'Min Grade' => 'min_grade',
        'Completed' => fn ($course) => match (true) {
            meets_grade($record['grades'][$course['course_id']] ?? null, $course['min_grade'] ?? PASSING_GRADE) => icon('check', 'h-8 w-8 text-green-500'),
            in_array($course['course_id'], $in_progress, true) => 'In-progress',
            default => '',
        },
    ], $courses);
}
page_end($back);
