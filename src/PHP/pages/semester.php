<?php
// Semester dates. Admins can start the next semester here.
const TERM_NOTES = [Term::CURRENT => ' (now)', Term::REGISTRATION => ' (registration open)'];

page_start('Semester Information');
if (page_role() === Role::ADMIN) :
    $missing = missing_grades($db);
    $next = term_label(term($db, Term::REGISTRATION));
    ?>
        <form class="m-8 text-white" method="post" action="start_semester.php" onsubmit="return confirm('This ends the current semester and cannot be undone. Continue?')"><?= csrf_field() ?>
            <p>Start <?= e($next) ?>: it becomes the current semester, students who finished their degree graduate, and registration opens for the semester after it.</p>
            <?php if ($missing) : ?>
            <p class="error mt-2"><?= $missing ?> grades are still missing for <?= e(term_label(term($db, Term::CURRENT))) ?>. Professors have to enter them first.</p>
            <?php else : ?>
            <?= submit_button("Start $next") ?>
            <?php endif; ?>
        </form>
<?php
endif;
heading('Semester Information');
data_table([
    'Semester' => fn ($semester) => term_label($semester) . (TERM_NOTES[$semester['term_status'] ?? ''] ?? ''),
    'First Day' => 'semester_start_time',
    'Last Day' => 'semester_end_time',
    'Registration Opens' => 'registration_date',
    'Last Day To Add Or Drop' => 'drop_course',
    'Grades Due' => 'grade_due',
], semester_list($db));
page_end();
