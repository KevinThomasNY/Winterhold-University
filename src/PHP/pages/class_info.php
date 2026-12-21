<?php
// Days and times of one class. Needs $back.
$class = find_class($db, input_id('crn'));

page_start('Faculty Schedule');
heading('Schedule For ' . ($class ? term_label($class) : ''));
data_table([
    'CRN' => 'crn',
    'Course Name' => 'course_name',
    'Course #' => 'course_id',
    'Course Credits' => 'course_credits',
    'Section' => 'section',
    'Day' => fn ($class) => day_names($class['day_id']),
    'Start Time' => 'period_start',
    'End Time' => 'period_end',
], array_filter([$class]));
page_end($back);
