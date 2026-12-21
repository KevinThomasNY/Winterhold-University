<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

// Current students by default. Past students stay on file, so the list comes in pages.
const PAGE_SIZE = 50;
const STATUSES = ['Active', 'Graduated', 'Left', 'All'];
const TYPES = ['All', 'Undergraduate', 'Graduate'];
$filters = [
    'q' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '',
    'type' => in_array($_GET['type'] ?? '', TYPES, true) ? $_GET['type'] : 'All',
    'status' => in_array($_GET['status'] ?? '', STATUSES, true) ? $_GET['status'] : 'Active',
];
$page = max(1, (int) ($_GET['page'] ?? 1));

// Every word has to match the first name, the last name or the ID
$where = [];
$values = [];
foreach (preg_split('/\s+/', $filters['q'], -1, PREG_SPLIT_NO_EMPTY) as $word) {
    $where[] = '(user.first_name like ? or user.last_name like ? or user.user_id = ?)';
    array_push($values, "$word%", "$word%", $word);
}
foreach (['type' => 'student.student_type = ?', 'status' => 'student.student_status = ?'] as $filter => $condition) {
    if ($filters[$filter] !== 'All') {
        $where[] = $condition;
        $values[] = $filters[$filter];
    }
}
$from = 'from student
    inner join user on user.user_id = student.student_id
    inner join student_major on student_major.student_id = student.student_id
    inner join major on major.major_id = student_major.major_id
    where ' . implode(' and ', $where ?: ['true']);
$total = (int) db_run($db, "select count(*) $from", $values)->fetchColumn();
$students = db_run($db, "select student.*, first_name, last_name, major_name $from
    order by last_name, first_name limit " . PAGE_SIZE . ' offset ' . min($total, ($page - 1) * PAGE_SIZE), $values)->fetchAll();

page_start('View Students');
?>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded">Students</span>
        <form class="m-8 flex flex-wrap items-end gap-4 text-white" method="get">
            <label>Name or ID<br><input type="search" name="q" value="<?= e($filters['q']) ?>" class="h-10 px-3 text-gray-700 border rounded-lg"></label>
            <label>Student type<br><select name="type" class="h-10 px-3 text-gray-700 border rounded-lg">
                <?php foreach (TYPES as $option) : ?>
                <option<?= $filters['type'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Status<br><select name="status" class="h-10 px-3 text-gray-700 border rounded-lg">
                <?php foreach (STATUSES as $option) : ?>
                <option<?= $filters['status'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select></label>
            <button type="submit" class="h-10 rounded-lg text-white bg-[#f8646c] px-9">Show</button>
        </form>
        <div class="mx-8"><?php page_links($total, $page, PAGE_SIZE, $filters); ?></div>
        <div class="mx-8 overflow-x-auto shadow-md sm:rounded-lg">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Student ID </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Name </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Student Type </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Major </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Status </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Schedule </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Info </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Transcript </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Majors/Minors </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Degree Audit </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student) : ?>
                    <tr class="bg-white border-b hover:bg-gray-50">
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?= e($student['student_id']) ?></td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?= e($student['student_type']) ?></td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?= e($student['major_name']) ?></td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?= e($student['student_status'] . ($student['status_date'] ? ' ' . $student['status_date'] : '')) ?></td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap">
                            <form action="add_course_student.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?= e($student['first_name']) ?>">
                                <input type="hidden" name="user_id" value="<?= e($student['student_id']) ?>">
                                <input type="hidden" name="user_type" value="<?= e($student['student_type']) ?>">
                                <input type="submit" value="Schedule" class="cursor-pointer text-blue-600 hover:underline bg-transparent">
                            </form>
                        </td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap">
                            <form action="view_info.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?= e($student['first_name']) ?>">
                                <input type="hidden" name="user_id" value="<?= e($student['student_id']) ?>">
                                <input type="hidden" name="user_type" value="<?= e($student['student_type']) ?>">
                                <input type="submit" value="View Info" class="cursor-pointer text-blue-600 hover:underline bg-transparent">
                            </form>
                        </td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap">
                            <form action="view_transcript.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?= e($student['first_name']) ?>">
                                <input type="hidden" name="student_id" value="<?= e($student['student_id']) ?>">
                                <input type="hidden" name="student_type" value="<?= e($student['student_type']) ?>">
                                <input type="submit" value="View Transcript" class="cursor-pointer text-blue-600 hover:underline bg-transparent">
                            </form>
                        </td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><a class="cursor-pointer text-blue-600 hover:underline bg-transparent" href="<?= $student['student_type'] === 'Undergraduate' ? 'changemajorsminors.php' : 'changemajors.php' ?>?student_id=<?= urlencode($student['student_id']) ?>">Change</a></td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap">
                            <form action="view_degree_audit.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?= e($student['first_name']) ?>">
                                <input type="hidden" name="student_id" value="<?= e($student['student_id']) ?>">
                                <input type="hidden" name="student_type" value="<?= e($student['student_type']) ?>">
                                <input type="submit" value="View Degree Audit" class="cursor-pointer text-blue-600 hover:underline bg-transparent">
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mx-8"><?php page_links($total, $page, PAGE_SIZE, $filters); ?></div>
<?php page_end();
