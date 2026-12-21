<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

const PAGE_SIZE = 50;
const TYPES = ['All', 'Student', 'Faculty', 'Admin', 'Researcher'];
$filters = [
    'q' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '',
    'type' => in_array($_GET['type'] ?? '', TYPES, true) ? $_GET['type'] : 'All',
];
$page = max(1, (int) ($_GET['page'] ?? 1));

// Every word has to match the first name, the last name or the ID
$where = [];
$values = [];
foreach (preg_split('/\s+/', $filters['q'], -1, PREG_SPLIT_NO_EMPTY) as $word) {
    $where[] = '(user.first_name like ? or user.last_name like ? or user.user_id = ?)';
    array_push($values, "$word%", "$word%", $word);
}
if ($filters['type'] !== 'All') {
    $where[] = 'user.user_type = ?';
    $values[] = $filters['type'];
}
$from = 'from user inner join login on login.user_id = user.user_id where ' . implode(' and ', $where ?: ['true']);
$total = (int) db_run($db, "select count(*) $from", $values)->fetchColumn();
$users = db_run($db, "select user.*, login.email $from
    order by last_name, first_name limit " . PAGE_SIZE . ' offset ' . min($total, ($page - 1) * PAGE_SIZE), $values)->fetchAll();

page_start('View All Users');
?>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded">Users</span>
        <form class="m-8 flex flex-wrap items-end gap-4 text-white" method="get">
            <label>Name or ID<br><input type="search" name="q" value="<?= e($filters['q']) ?>" class="h-10 px-3 text-gray-700 border rounded-lg"></label>
            <label>User type<br><select name="type" class="h-10 px-3 text-gray-700 border rounded-lg">
                <?php foreach (TYPES as $option) : ?>
                <option<?= $filters['type'] === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select></label>
            <button type="submit" class="h-10 rounded-lg text-white bg-[#f8646c] px-9">Show</button>
        </form>
        <div class="mx-8"><?php page_links($total, $page, PAGE_SIZE, $filters); ?></div>
        <div class="mx-8 overflow-x-auto shadow-md sm:rounded-lg">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> User ID </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> User Type </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> First Name </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Last Name </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Email </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> DOB </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Address </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> City </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> State </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Zip Code </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Edit Info </th>
                        <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Delete User </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user) : ?>
                    <tr class="bg-white border-b hover:bg-gray-50">
                        <?php foreach (['user_id', 'user_type', 'first_name', 'last_name', 'email', 'date_of_birth', 'address', 'city', 'state', 'zip'] as $field) : ?>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?= e($user[$field]) ?></td>
                        <?php endforeach; ?>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap">
                            <form action="edit_info.php" method="post"><?= csrf_field() ?>
                                <?php foreach (['email', 'user_id', 'first_name', 'last_name', 'date_of_birth', 'address', 'city', 'state', 'zip'] as $field) : ?>
                                <input type="hidden" name="<?= $field ?>" value="<?= e($user[$field]) ?>">
                                <?php endforeach; ?>
                                <input type="submit" value="Edit" class="cursor-pointer text-blue-600 hover:underline bg-transparent">
                            </form>
                        </td>
                        <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap">
                            <?php if ($user['user_id'] == $_SESSION['sess_user_id']) : ?>
                            You Cannot Delete Yourself
                            <?php else : ?>
                            <a class="text-red-600 hover:underline" href="drop_user.php?id=<?= urlencode($user['user_id']) ?>">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mx-8"><?php page_links($total, $page, PAGE_SIZE, $filters); ?></div>
<?php page_end();
