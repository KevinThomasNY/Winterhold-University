<?php
// The frame around every page: head, side menu, header and footer.
//
//   page_start('Majors', ['alerts']);   everything above the page's own content
//   page_end();                         everything below it
//
// Features: 'alerts' (SweetAlert2), 'tables' (sortable DataTables),
//           'charts' (Chart.js) and 'form' (form styles).
// The menus themselves are in menu.php.

const PAGE_LIBRARIES = [
    'alerts' => '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>',
    'charts' => '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>',
    'tables' => '<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>',
];

/** The role folder this page is in: Admin, Faculty, Researcher, Student or Visitor. */
function page_role(): string
{
    return ucfirst(strtolower(basename(dirname($_SERVER['SCRIPT_NAME']))));
}

function page_head(string $title, array $features = [], bool $tailwind = true): void
{
    $style = in_array('tables', $features, true) ? 'master' : (in_array('form', $features, true) ? 'form' : 'home');
    ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="shortcut icon" type="image/png" href="../../resources/images/favicon.png">
    <?php if ($tailwind) : ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php endif; ?>
    <link rel="stylesheet" href="../../css/base.css">
    <link rel="stylesheet" href="../../css/<?= $style ?>.css">
    <?= implode("\n    ", array_intersect_key(PAGE_LIBRARIES, array_flip($features))) ?>

    <link rel="stylesheet" href="../../css/layout.css">
</head>
<?php
}

function page_start(string $title, array $features = []): void
{
    require_once __DIR__ . '/menu.php';
    $visitor = page_role() === 'Visitor';
    page_head($title, $features);
    ?>

<body>
    <nav id="side-menu" class="sidebar fixed flex flex-col top-0 left-0 w-64 h-full bg-blue-900 dark:bg-gray-900 text-white z-10" aria-label="Main menu">
        <ul class="overflow-y-auto overflow-x-hidden flex flex-col flex-grow py-4 space-y-1">
            <li class="px-5 text-sm font-light tracking-wide text-gray-400 uppercase">
                <?= $visitor ? 'Welcome' : e(page_role()) . ':<br>' . e($_SESSION['sess_first_name'] . ' ' . $_SESSION['sess_last_name']) ?>

            </li>
            <?php foreach (menu_items(page_role()) as [$link, $label, $icon]) : ?>
            <li>
                <a href="<?= e($link) ?>" class="flex flex-row items-center h-11 hover:bg-blue-800 dark:hover:bg-gray-600 border-l-4 border-transparent hover:border-blue-500 dark:hover:border-gray-800 pr-6"<?= $link === basename($_SERVER['SCRIPT_NAME']) ? ' aria-current="page"' : '' ?>>
                    <span class="ml-4"><?= MENU_ICONS[$icon] ?></span>
                    <span class="ml-2 text-sm tracking-wide truncate"><?= e($label) ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="h-full mt-14 mb-10 md:ml-64">
        <header class="header m-8">
            <div class="navbar">
                <a href="../../home.html" class="nav-logo">Winterhold University</a>
                <a href="<?= $visitor ? '../login.php' : '../../home.html' ?>" class="header-link"><?= $visitor ? 'Log In' : 'Home' ?></a>
                <button type="button" class="menu-button" aria-label="Menu" aria-controls="side-menu" aria-expanded="false">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </button>
            </div>
        </header>
<?php
}

/** Links for the footer as label => address. Without any, it links back to the top. */
function page_end(array $links = []): void
{
    ?>
        <footer class="p-4 bg-white rounded-lg shadow md:flex md:items-center md:justify-between md:p-6 dark:bg-gray-800">
            <span class="text-sm text-gray-500 sm:text-center dark:text-gray-400">© <?= date('Y') ?> <a href="../../home.html" class="hover:underline">Winterhold University</a>. All Rights Reserved. </span>
            <ul class="flex flex-wrap items-center mt-3 text-sm text-gray-500 dark:text-gray-400 sm:mt-0">
                <?php foreach ($links as $label => $address) : ?>
                <li><a href="<?= e($address) ?>" class="inline-block text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2"><?= e($label) ?></a></li>
                <?php endforeach; ?>
                <?php if (!$links) : ?>
                <li><a href="#" class="mr-4 hover:underline md:mr-6">Back To Top</a></li>
                <?php endif; ?>
            </ul>
        </footer>
    </div>
    <script src="../../JavaScript/layout.js"></script>
</body>

</html>
<?php
}

/** Options for the department filters. The pages expect the quotes around each value. */
function department_options(PDO $db): void
{
    $names = $db->query('select department_name from department order by department_name')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['All Departments', ...$names] as $name) {
        echo '<option value="' . e("'$name'") . '">' . e($name) . '</option>';
    }
}

/** "Showing 1-50 of 900" with links to the previous and next page of a list. */
function page_links(int $total, int $page, int $size, array $filters): void
{
    $link = fn (int $to, string $label): string => '<a class="underline mx-2" href="?' . e(http_build_query($filters + ['page' => $to])) . '">' . $label . '</a>';
    echo '<p class="text-white my-4">' . ($total ? 'Showing ' . (($page - 1) * $size + 1) . '-' . min($total, $page * $size) . " of $total" : 'Nobody found')
        . ($page > 1 ? $link($page - 1, 'Previous') : '') . ($page * $size < $total ? $link($page + 1, 'Next') : '') . '</p>';
}

/** Turns "MWF" into "Monday/Wednesday/Friday". */
function day_names(string $days): string
{
    $names = ['M' => 'Monday', 'T' => 'Tuesday', 'W' => 'Wednesday', 'R' => 'Thursday', 'F' => 'Friday'];
    return implode('/', array_map(fn ($day) => $names[$day] ?? $day, str_split($days)));
}

/** A pop-up with the reasons, or with the success title, and then the next page. */
function show_result(array $problems, string $success, string $next): never
{
    $popup = $problems
        ? ['icon' => 'error', 'title' => 'Error...', 'html' => implode('<br>', array_map('e', $problems)), 'confirmButtonText' => 'Go back!']
        : ['icon' => 'success', 'title' => $success, 'timer' => 2000, 'timerProgressBar' => true, 'showConfirmButton' => false];
    $popup += ['allowOutsideClick' => false, 'allowEscapeKey' => false];
    page_head($problems ? 'Error' : 'Success', ['alerts'], false);
    ?>

<body>
    <script>
        Swal.fire(<?= js($popup) ?>).then(() => { window.location = <?= js($next) ?>; });
    </script>
</body>

</html>
<?php
    exit;
}
