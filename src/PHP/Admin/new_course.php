<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

// Course numbers start with the letters of their department.
const COURSE_PREFIXES = [
    'Accounting, Taxation & Business Law' => 'BU',
    'American Studies/Media & Communications' => 'AS',
    'Biological Sciences' => 'BS',
    'Chemistry and Physics' => 'CP',
    'English' => 'EL',
    'Exceptional Education & Learning' => 'ED',
    'History & Philosophy' => 'HI',
    'Mathematics' => 'MA',
    'Computer & Information Science' => 'CS',
    'Modern Languages' => 'ML',
    'Politics, Economics & Law' => 'PE',
    'Psychology' => 'PY',
    'Public Health' => 'PH',
    'Visual Arts' => 'VA',
];

if (isset($_POST['department_name'])) {
    $department = $_POST['department_name'];
    $number = $_POST['courseNumber'] ?? '';
    if (!isset(COURSE_PREFIXES[$department]) || !preg_match('/^\d{4}$/', $number)) {
        deny(400, 'Choose a department and a course number of 4 digits.');
    }
    $course_id = COURSE_PREFIXES[$department] . $number;
    $name = $_POST['courseName'] ?? '';

    $problems = [];
    if (db_run($db, 'select 1 from course where course_name = ?', [$name])->fetchColumn()) {
        $problems[] = 'Course name already used';
    }
    if (db_run($db, 'select 1 from course where course_id = ?', [$course_id])->fetchColumn()) {
        $problems[] = 'Course number already used';
    }
    // "Mathematics" and "Computer & Information Science" share one department.
    $department_id = db_run($db, "select department_id from department where department_name like concat('%', ?, '%')", [$department])->fetchColumn();
    $problems = $problems ?: attempt($db, fn () => db_run(
        $db,
        'insert into course (course_id, course_name, course_credits, department_id, course_description) values (?, ?, ?, ?, ?)',
        [$course_id, $name, $_POST['courseCredits'] ?? null, $department_id ?: null, trim($_POST['courseDescription'] ?? '') ?: null]
    ), 'Course Not Added');
    show_result($problems, 'New Course Added Successfully...', $problems ? 'new_course.php' : 'home_course_catolog.php');
}

page_start('Add New Course');
?>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Add New Course</span>
        <form class="m-8" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
            <!-- add a select box containing options -->
            <!-- for SELECT query -->
            <h2 class="text-white">Select Department:</h2>
            <div class="relative inline-block w-100 text-gray-700">
                <select id="select" name="department_name" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                    <?php foreach (array_keys(COURSE_PREFIXES) as $name) : ?>
                    <option value="<?= e($name) ?>"><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                        <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" fill-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
            <h2 class="mt-3 text-white">Enter Course Name:</h2>
            <input type="text" name="courseName" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-1/4 p-2.5" pattern="[A-Za-z0-9 ,#'\/.]{3,100}" title="Course Name must be between 3-100 characters" required>
            <h2 class="mt-3 text-white">Enter Course Number (Must be exactly 4 digits):</h2>
            <input type="text" name="courseNumber" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-1/4 p-2.5" pattern="[0-9]{4}" title="Course Number must be exactly 4 digits" required>
            <h2 class="mt-3 text-white">Enter Course Description (optional):</h2>
            <textarea name="courseDescription" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-1/4 p-2.5" rows="3" maxlength="300"></textarea>
            <h2 class="mt-3 text-white">Enter Course Credits:</h2>
            <input type="number" name="courseCredits" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-30 p-2.5" min="1" max="20" required>
            <input class="block mt-5" type="submit" value="Submit"></p>
        </form>
<?php page_end();
