<?php
// Majors, filtered by department and level.
const MAJOR_FILTERS = [
    'undergraduate' => ['Undergraduate', 'Undergraduate Majors', Level::UNDERGRADUATE],
    'graduate' => ['Graduate', 'Graduate Majors', Level::GRADUATE],
    'both' => ['Both', 'All Majors', null],
];
$chosen = input('majorType');
$missing = is_post() && $chosen === '';
[, $title, $level] = MAJOR_FILTERS[$chosen] ?? MAJOR_FILTERS['both'];
$majors = major_list($db, $missing ? null : chosen_department(), $level);

page_start('Majors', ['alerts']);
form_start();
department_field($db);
?>
            <p class="mt-4 text-white">Major Type:</p>
            <?php foreach (MAJOR_FILTERS as $value => [$label]) : ?>
            <label class="mr-6 text-white"><input<?= attributes(['type' => 'radio', 'name' => 'majorType', 'value' => $value, 'checked' => $value === $chosen]) ?>> <?= e($label) ?></label>
            <?php endforeach; ?>
            <span class="error">* <?= $missing ? 'Major Type Required' : '' ?></span>
<?php
form_end();
heading($title);
data_table(['Major Name' => 'major_name', 'Department Name' => 'department_name'], $majors);
if ($missing) {
    popup(['title' => 'Please Select a Major Type', 'timer' => REMINDER_POPUP_MS, 'timerProgressBar' => true]);
} elseif (is_post()) {
    empty_popup($majors, 'Warning!', "There is no $chosen degree from the " . input('department_name') . ' department.');
}
page_end();
