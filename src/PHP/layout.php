<?php
// The frame around every page: head, side menu, header and footer.
//
//   page_start('Majors', ['alerts']);   everything above the page's own content
//   page_end();                         everything below it
//
// Features: 'alerts' (SweetAlert2), 'tables' (sortable DataTables) and
//           'charts' (Chart.js).
// The menus themselves are in menu.php, what goes on a page in components.php.
// Login pages use public_page_start() and public_page_end().

const PAGE_LIBRARIES = [
    'alerts' => '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>',
    'charts' => '<link rel="stylesheet" href="/css/stats.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="/JavaScript/charts.js"></script>',
    'tables' => '<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="/css/master.css">
    <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>',
];

/** Footer links that several pages share. */
final class BackTo
{
    const FACULTY_LIST = ['Go Back To View Faculty' => 'view_faculty.php'];
    const STUDENT_LIST = ['Go Back To View Students' => 'view_students.php'];
    const TEACHING_SCHEDULE = ['Go Back to View Schedule' => 'faculty_schedule.php'];
    const STUDENT_SCHEDULE = ['Go Back to View Schedule' => 'add_course_student.php'];
    const MASTER_SCHEDULE = ['Go Back to View Master Schedule' => 'home_master_schedule.php'];
    const COURSE_CATALOG = ['Go Back To Course Catalog' => 'home_course_catolog.php'];
    const UPDATE_SCHEDULE = ['Update Master Schedule' => 'update_master.php'];
    const HOLDS = ['Go Back To Student Hold' => 'student_hold.php'];
}

/** The role folder this page is in: Admin, Faculty, Researcher, Student or Visitor. */
function page_role(): string
{
    return ucfirst(strtolower(basename(dirname($_SERVER['SCRIPT_NAME']))));
}

function page_head(string $title, array $features = [], bool $tailwind = true): void
{
    ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="shortcut icon" type="image/png" href="/resources/images/favicon.png">
    <?php if ($tailwind) : ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php endif; ?>
    <link rel="stylesheet" href="/css/base.css">
    <link rel="stylesheet" href="/css/home.css">
    <?= implode("\n    ", array_intersect_key(PAGE_LIBRARIES, array_flip($features))) ?>

    <link rel="stylesheet" href="/css/layout.css">
</head>
<?php
}

function page_start(string $title, array $features = []): void
{
    require_once __DIR__ . '/menu.php';
    global $db;
    $visitor = page_role() === Role::VISITOR;
    page_head($title, $features);
    ?>

<body>
    <nav id="side-menu" class="sidebar fixed flex flex-col top-0 left-0 w-64 h-full bg-blue-900 text-white z-10" aria-label="Main menu">
        <ul class="overflow-y-auto overflow-x-hidden flex flex-col flex-grow py-4 space-y-1">
            <li class="px-5 text-sm font-light tracking-wide text-gray-400 uppercase">
                <?= $visitor ? 'Welcome' : e(page_role()) . ':<br>' . e(signed_in('first_name') . ' ' . signed_in('last_name')) ?>

            </li>
            <?php foreach (menu_items($db, page_role()) as [$link, $label, $icon]) : ?>
            <li>
                <a href="<?= e($link) ?>" class="flex flex-row items-center h-11 hover:bg-blue-800 border-l-4 border-transparent hover:border-blue-500 pr-6"<?= $link === basename($_SERVER['SCRIPT_NAME']) ? ' aria-current="page"' : '' ?>>
                    <span class="ml-4"><?= icon($icon, 'h-5 w-5 text-white') ?></span>
                    <span class="ml-2 text-sm tracking-wide truncate"><?= e($label) ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="h-full mt-14 mb-10 md:ml-64">
        <header class="header m-8">
            <div class="navbar">
                <a href="/home.html" class="nav-logo"><?= SCHOOL_NAME ?></a>
                <a href="<?= $visitor ? '/PHP/login.php' : '/home.html' ?>" class="header-link"><?= $visitor ? 'Log In' : 'Home' ?></a>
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
        <footer class="p-4 bg-white rounded-lg shadow md:flex md:items-center md:justify-between md:p-6">
            <span class="text-sm text-gray-500 sm:text-center">© <?= date('Y') ?> <a href="/home.html" class="hover:underline"><?= SCHOOL_NAME ?></a>. All Rights Reserved. </span>
            <ul class="flex flex-wrap items-center mt-3 text-sm text-gray-500 sm:mt-0">
                <?php foreach ($links as $label => $address) : ?>
                <li><a href="<?= e($address) ?>" class="inline-block text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2"><?= e($label) ?></a></li>
                <?php endforeach; ?>
                <?php if (!$links) : ?>
                <li><a href="#" class="mr-4 hover:underline md:mr-6">Back To Top</a></li>
                <?php endif; ?>
            </ul>
        </footer>
    </div>
    <script src="/JavaScript/layout.js"></script>
</body>

</html>
<?php
}

/** Turns "MWF" into "Monday/Wednesday/Friday". */
function day_names(string $days): string
{
    return implode('/', array_map(fn ($day) => DAY_NAMES[$day] ?? $day, str_split($days)));
}

/** A pop-up with the reasons, or with the success title, and then the next page. */
function show_result(array $problems, string $success, string $next): never
{
    page_head($problems ? 'Error' : 'Success', ['alerts'], false);
    echo '<body>';
    popup(($problems
        ? ['icon' => 'error', 'title' => 'Error...', 'html' => implode('<br>', array_map('e', $problems)), 'confirmButtonText' => 'Go back!']
        : ['icon' => 'success', 'title' => $success, 'timer' => SUCCESS_POPUP_MS, 'timerProgressBar' => true, 'showConfirmButton' => false]
    ) + ['allowOutsideClick' => false, 'allowEscapeKey' => false], $next);
    echo '</body></html>';
    exit;
}

// ------------------------------------------------- login and forgot password

function public_page_start(string $title): void
{
    page_head($title, [], false);
    ?>

<body>
    <div class="container">
        <header class="header">
            <nav class="navbar">
                <a href="/home.html" class="nav-logo"><?= SCHOOL_NAME ?></a>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="/home.html" class="nav-link register">Home</a>
                    </li>
                </ul>
                <div class="hamburger">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </div>
            </nav>
        </header>
        <section class="login">
            <h1><?= e($title) ?></h1>
<?php
}

function login_field(string $label, string $name, string $type): void
{
    echo '<label for="' . e($name) . '">' . e($label) . '</label><br>'
        . '<input' . attributes(['type' => $type, 'id' => $name, 'name' => $name, 'required' => true]) . '><br><br>';
}

function public_page_end(): void
{
    ?>
        </section>
    </div>
    <script src="/JavaScript/hamburger_menu.js"></script>
</body>

</html>
<?php
}
