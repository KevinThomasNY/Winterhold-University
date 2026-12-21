<?php
// Academic calendar of one semester. Opens on the current one.

$semesters = $db->query('select * from semester order by semester_year desc, semester_id')->fetchAll(PDO::FETCH_ASSOC);
$byId = array_column($semesters, null, 'semester_id');
$shown = $byId[is_string($_GET['semester'] ?? null) ? $_GET['semester'] : ''] ?? term($db, 'current');
$events = db_run($db, 'select * from calendar_event where semester_id = ? order by starts_on, event_id', [$shown['semester_id']])->fetchAll();
$date = fn (string $day): string => date('l, F j, Y', strtotime($day));

page_start('Academic Calendar');
?>
        <form class="m-8" method="get">
            <label class="text-white" for="semester">Select Semester:</label>
            <select id="semester" name="semester" class="h-10 px-3 text-base text-gray-700 border rounded-lg" onchange="this.form.submit()">
                <?php foreach ($semesters as $semester) : ?>
                <option value="<?= e($semester['semester_id']) ?>"<?= $semester['semester_id'] === $shown['semester_id'] ? ' selected' : '' ?>><?= e(term_label($semester)) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="text-white">Show</button></noscript>
        </form>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded">Academic Calendar <?= e(term_label($shown)) ?></span>
        <div class="mx-8 overflow-x-auto shadow-md sm:rounded-lg">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Date </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Event </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event) : ?>
                    <tr class="bg-white border-b hover:bg-gray-50">
                        <td class="py-4 px-6 text-sm font-medium text-gray-900"><?= e($date($event['starts_on']) . ($event['ends_on'] ? ' to ' . $date($event['ends_on']) : '')) ?></td>
                        <td class="py-4 px-6 text-sm text-gray-500"><?= e($event['event_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
<?php page_end();
