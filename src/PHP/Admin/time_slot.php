<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$days = $_POST['day'] ?? [];
$messages = is_array($days) && $days ? add_time_slots($db, $days, input('start'), input('end')) : [];
if ($messages === null) {
    show_result(['Something went wrong'], '', 'time_slot.php');
}

page_start('Time Slot');
heading('Add Time Slot');
form_start();
?>
            <p class="text-white">Select Days:</p>
            <?php foreach (DAY_NAMES as $day => $name) : ?>
            <label class="block text-white"><input type="checkbox" name="day[]" value="<?= $day ?>"> <?= $name ?></label>
            <?php endforeach; ?>
<?php
input_field('start', 'Start Time:', ['type' => 'time']);
input_field('end', 'End Time:', ['type' => 'time']);
form_end();
foreach ($messages as $message) {
    echo '<p class="mx-8 text-white">' . e($message) . '</p>';
}
heading("Time Slot's");
data_table(['Time Slot ID' => 'time_slot_id', 'Days' => 'day_id', 'Period Start Time' => 'period_start', 'Period End Time' => 'period_end'], time_slots($db));
page_end();
