<?php
// Academic calendar of one semester. Opens on the current one.
$semesters = array_column(semester_list($db), null, 'semester_id');
$shown = $semesters[input('semester')] ?? term($db, Term::CURRENT);
$events = db_all($db, 'select * from calendar_event where semester_id = ? order by starts_on, event_id', [$shown['semester_id']]);
$date = fn (string $day): string => date('l, F j, Y', strtotime($day));

page_start('Academic Calendar');
?>
        <form class="m-8" method="get">
            <?php select_field('semester', 'Select Semester:', array_map(term_label(...), $semesters), $shown['semester_id'], attributes: ['onchange' => 'this.form.submit()']) ?>

            <noscript><?= submit_button('Show') ?></noscript>
        </form>
<?php
heading('Academic Calendar ' . term_label($shown));
data_table([
    'Date' => fn ($event) => $date($event['starts_on']) . ($event['ends_on'] ? ' to ' . $date($event['ends_on']) : ''),
    'Event' => 'event_name',
], $events);
page_end();
