<?php
// Queries that more than one page needs. The rules, and everything that changes
// data, are in rules.php.

/** A person's full name, from a row with first_name and last_name. */
function full_name(array $person): string
{
    return $person['first_name'] . ' ' . $person['last_name'];
}

// Filters by department take null for "all departments".

// ----------------------------------------------------- courses and programs

function department_names(PDO $db): array
{
    return db_column($db, 'select department_name from department order by department_name');
}

function course_list(PDO $db, ?string $department = null): array
{
    return db_all($db, 'select course.*, department_name from course
        inner join department on course.department_id = department.department_id
        where department_name = coalesce(?, department_name)
        order by department_name, course_id', [$department]);
}

/** Courses to pass before this one. course_id is the prerequisite. */
function prerequisites(PDO $db, mixed $courseId): array
{
    return db_all($db, 'select course.*, department_name, minimum_grade from prerequite
        inner join course on course.course_id = prerequite.prereq_id
        inner join department on department.department_id = course.department_id
        where prerequite.course_id = ?', [$courseId]);
}

/** Pass a level to get only the undergraduate or only the graduate majors. */
function major_list(PDO $db, ?string $department = null, ?string $level = null): array
{
    $majors = db_all($db, 'select major.*, department_name from major
        inner join department on major.department_id = department.department_id
        where department_name = coalesce(?, department_name)
        order by major_id', [$department]);
    return array_values(array_filter($majors, fn ($major) => $level === null || major_level($major) === $level));
}

function minor_list(PDO $db, ?string $department = null): array
{
    return db_all($db, 'select minor.*, department_name from minor
        inner join department on minor.department_id = department.department_id
        where department_name = coalesce(?, department_name)
        order by minor_id', [$department]);
}

/** Required courses of a program. $program is 'major' or 'minor'. */
function program_requirements(PDO $db, string $program, mixed $programId): array
{
    $sql = [
        'major' => 'select course.*, min_grade from major_requirements inner join course using (course_id) where major_id = ?',
        'minor' => 'select course.*, min_grade from minor_requirements inner join course using (course_id) where minor_id = ?',
    ][$program];
    return db_all($db, $sql, [$programId]);
}

// ----------------------------------------------------------------- classes

// Everything a schedule shows about a class_section
const CLASS_COLUMNS = 'class_section.*, course.course_id, course.course_credits, department.department_name,
    user.first_name, user.last_name, building.building_name, room.room_number,
    ts_day.day_id, period.period_start, period.period_end, semester.semester_name, semester.semester_year, semester.term_status';
const CLASS_JOINS = 'inner join course on class_section.course_name = course.course_name
    inner join department_faculty on class_section.faculty_id = department_faculty.faculty_id
    inner join department on department_faculty.department_id = department.department_id
    inner join user on class_section.faculty_id = user.user_id
    inner join building on class_section.building_id = building.building_id
    inner join room on class_section.room_id = room.room_id
    inner join time_slot on class_section.time_slot_id = time_slot.time_slot_id
    inner join ts_day on time_slot.day_id = ts_day.time_slot_day
    inner join period on time_slot.period_id = period.period_id
    inner join semester on class_section.semester_id = semester.semester_id';

/** The master schedule of one semester. */
function class_list(PDO $db, string $semesterId, ?string $department = null): array
{
    return db_all($db, 'select ' . CLASS_COLUMNS . ' from class_section ' . CLASS_JOINS . '
        where class_section.semester_id = ? and department_name = coalesce(?, department_name)
        order by course.course_id, class_section.crn', [$semesterId, $department]);
}

function find_class(PDO $db, mixed $crn): ?array
{
    return db_row($db, 'select ' . CLASS_COLUMNS . ' from class_section ' . CLASS_JOINS . ' where class_section.crn = ?', [$crn]);
}

/** The classes a professor teaches in the current or the registration semester. */
function professor_classes(PDO $db, mixed $facultyId, string $termStatus): array
{
    return db_all($db, 'select ' . CLASS_COLUMNS . ' from class_section ' . CLASS_JOINS . '
        where class_section.faculty_id = ? and term_status = ? order by class_section.crn', [$facultyId, $termStatus]);
}

/** A student's classes and grades, oldest first. Term::PAST gives everything finished. */
// Not "term_status <=> ?": the column is unique, so MySQL would stop at one past semester
function student_classes(PDO $db, mixed $studentId, ?string $termStatus): array
{
    return db_all($db, 'select grade, ' . CLASS_COLUMNS . ' from student_history
        inner join class_section on class_section.crn = student_history.crn ' . CLASS_JOINS . '
        where student_id = ? and coalesce(term_status, "") = coalesce(?, "")
        order by semester_year, semester.semester_id desc, course.course_id', [$studentId, $termStatus]);
}

/** Everybody in a class, or only one student. */
function class_students(PDO $db, mixed $crn, mixed $studentId = null): array
{
    return db_all($db, 'select student_history.*, first_name, last_name, major_name from student_history
        inner join user on user.user_id = student_history.student_id
        inner join student_major on student_major.student_id = student_history.student_id
        inner join major on major.major_id = student_major.major_id
        where crn = ? and student_history.student_id = coalesce(?, student_history.student_id)', [$crn, $studentId]);
}

/** One student in one class, with the grade. Stops the page when the student is not in it. */
function find_class_student(PDO $db, mixed $crn, mixed $studentId): array
{
    return class_students($db, $crn, $studentId)[0] ?? deny(Http::BAD_REQUEST, 'This student is not in this class.');
}

/** All times a class can meet, by day and hour. */
function time_slots(PDO $db): array
{
    return db_all($db, 'select time_slot_id, ts_day.day_id, period_start, period_end from time_slot
        inner join ts_day on time_slot.day_id = ts_day.time_slot_day
        inner join period on period.period_id = time_slot.period_id
        order by ts_day.day_id, time_slot.period_id');
}

/** Labs and lecture rooms. */
function classrooms(PDO $db): array
{
    return db_all($db, 'select room_id, room_number, building_used from room
        inner join building on building.building_id = room.building_id
        where building.building_id in (?, ?) order by building.building_id, room_id', Building::CLASSROOMS);
}

/** All semesters, newest first. */
function semester_list(PDO $db): array
{
    return db_all($db, 'select * from semester order by semester_year desc, semester_id');
}

// ------------------------------------------ choices for drop-downs, by value

/** "Ada Lovelace (Department: Mathematics)" by user ID. */
function professor_options(PDO $db): array
{
    return array_map(fn ($p) => full_name($p) . " (Department: {$p['department_name']})", array_column(professor_list($db), null, 'user_id'));
}

function classroom_options(PDO $db): array
{
    return array_map(fn ($room) => "{$room['building_used']} {$room['room_number']}", array_column(classrooms($db), null, 'room_id'));
}

/** "MW 9:30am-10:45am" by time slot ID. */
function time_slot_options(array $slots): array
{
    return array_map(time_slot_label(...), array_column($slots, null, 'time_slot_id'));
}

function time_slot_label(array $slot): string
{
    return "{$slot['day_id']} {$slot['period_start']}-{$slot['period_end']}";
}

// ------------------------------------------------------------------ people

/** The user with the login email. */
function find_user(PDO $db, mixed $userId): ?array
{
    return db_row($db, 'select user.*, email from user inner join login on login.user_id = user.user_id where user.user_id = ?', [$userId]);
}

/** Everything about one student. Stops the page when there is no such student. */
function find_student(PDO $db, mixed $studentId): array
{
    return db_row($db, 'select user.*, login.email, student.*, major.major_id, major_name, major.number_of_credits, department_name,
            minor.minor_id, minor_name, student_year,
            coalesce(undergraduate_student.student_type, graduate_student.student_type) as study_load
        from student
        inner join user on user.user_id = student.student_id
        inner join login on login.user_id = student.student_id
        inner join student_major on student_major.student_id = student.student_id
        inner join major on major.major_id = student_major.major_id
        inner join department on department.department_id = major.department_id
        left join student_minor on student_minor.student_id = student.student_id
        left join minor on minor.minor_id = student_minor.minor_id
        left join undergraduate_student on undergraduate_student.student_id = student.student_id
        left join graduate_student on graduate_student.student_id = student.student_id
        where student.student_id = ?', [$studentId]) ?? deny(Http::NOT_FOUND, 'Student not found.');
}

/** Professors, without the department chairs. */
function professor_list(PDO $db, ?string $department = null): array
{
    return db_all($db, 'select user.*, department_name from faculty
        inner join user on user.user_id = faculty.faculty_id
        inner join department_faculty on department_faculty.faculty_id = faculty.faculty_id
        inner join department on department.department_id = department_faculty.department_id
        where f_rank <> ? and department_name = coalesce(?, department_name)
        order by user.user_id', [Rank::CHAIR, $department]);
}

/** Students a professor advises. */
function advisees(PDO $db, mixed $facultyId): array
{
    return db_all($db, 'select advisor.*, first_name, last_name, major_name, student_type from advisor
        inner join student on student.student_id = advisor.student_id
        inner join user on user.user_id = advisor.student_id
        inner join student_major on student_major.student_id = advisor.student_id
        inner join major on major.major_id = student_major.major_id
        where faculty_id = ?', [$facultyId]);
}

/** The professors who advise a student. */
function student_advisors(PDO $db, mixed $studentId): array
{
    return db_all($db, 'select advisor.*, first_name, last_name, department_name from advisor
        inner join user on user.user_id = advisor.faculty_id
        inner join department_faculty on department_faculty.faculty_id = advisor.faculty_id
        inner join department on department.department_id = department_faculty.department_id
        where student_id = ?', [$studentId]);
}

/** Holds of one student, or of everybody. */
function student_holds(PDO $db, mixed $studentId = null): array
{
    return db_all($db, 'select student_hold.*, hold_type, first_name, last_name, student_type from student_hold
        inner join hold on hold.hold_id = student_hold.hold_id
        inner join student on student.student_id = student_hold.student_id
        inner join user on user.user_id = student_hold.student_id
        where student_hold.student_id = coalesce(?, student_hold.student_id)', [$studentId]);
}

// -------------------------------------------------- long lists, page by page

/** Conditions and values for a search. Every word has to match the first name, the last name or the ID. */
function name_search(string $words): array
{
    $where = $values = [];
    foreach (preg_split('/\s+/', $words, -1, PREG_SPLIT_NO_EMPTY) as $word) {
        $where[] = '(user.first_name like ? or user.last_name like ? or user.user_id = ?)';
        array_push($values, "$word%", "$word%", $word);
    }
    return [$where, $values];
}

/** One page of people: ['rows' => ..., 'total' => ..., 'page' => ...]. */
function people_page(PDO $db, string $columns, string $from, array $where, array $values, int $page): array
{
    $from .= $where ? ' where ' . implode(' and ', $where) : '';
    $total = db_value($db, "select count(*) from $from", $values);
    $offset = min($total, ($page - 1) * PAGE_SIZE);
    $rows = db_all($db, "select $columns from $from order by last_name, first_name limit " . PAGE_SIZE . " offset $offset", $values);
    return ['rows' => $rows, 'total' => $total, 'page' => $page];
}
