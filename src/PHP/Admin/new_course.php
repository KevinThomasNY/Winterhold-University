<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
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
const NUMBER_PATTERN = '[0-9]{' . COURSE_NUMBER_DIGITS . '}';

if (is_post()) {
    [$department, $number] = [input('department_name'), input('courseNumber')];
    if (!isset(COURSE_PREFIXES[$department]) || !preg_match('/^' . NUMBER_PATTERN . '$/', $number)) {
        deny(Http::BAD_REQUEST, 'Choose a department and a course number of ' . COURSE_NUMBER_DIGITS . ' digits.');
    }
    $problems = add_course($db, COURSE_PREFIXES[$department] . $number, $department, $_POST);
    show_result($problems, 'New Course Added Successfully...', $problems ? 'new_course.php' : 'home_course_catolog.php');
}

page_start('Add New Course');
heading('Add New Course');
form_start();
select_field('department_name', 'Select Department:', same_labels(array_keys(COURSE_PREFIXES)));
input_field('courseName', 'Enter Course Name:', ['pattern' => "[A-Za-z0-9 ,#'\\/.]{3,100}", 'title' => 'Course Name must be between 3-100 characters']);
input_field('courseNumber', 'Enter Course Number (Must be exactly ' . COURSE_NUMBER_DIGITS . ' digits):', [
    'pattern' => NUMBER_PATTERN, 'title' => 'Course Number must be exactly ' . COURSE_NUMBER_DIGITS . ' digits',
]);
field_label('Enter Course Description (optional):', 'courseDescription');
?>
            <textarea id="courseDescription" name="courseDescription" class="block w-1/4 p-2.5 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg" rows="3" maxlength="<?= MAX_COURSE_DESCRIPTION ?>"></textarea>
<?php
input_field('courseCredits', 'Enter Course Credits:', ['type' => 'number', 'min' => 1, 'max' => MAX_COURSE_CREDITS]);
form_end();
page_end();
