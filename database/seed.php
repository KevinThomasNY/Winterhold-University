<?php
// Builds the database and fills it with fake people, classes and grades.
//
//   php seed.php           only if there is no data yet (runs on every start)
//   php seed.php --fresh   DELETES everything first, then rebuilds
//
// The random seed is fixed, so every run produces the same data. All people are
// invented and every email uses the reserved .example domain.
//
// Spring 2022 is the current semester and Fall 2022 is open for registration.
// The app reads both from semester.term_status.

declare(strict_types=1);

const CURRENT = 'SEMS2022';
const REGISTRATION = 'SEMF2022';
const TERMS = [
    'SEMF2017', 'SEMS2018', 'SEMF2018', 'SEMS2019', 'SEMF2019', 'SEMS2020',
    'SEMF2020', 'SEMS2021', 'SEMF2021', CURRENT, REGISTRATION,
];
const SEATS = 30;
const EMAIL_DOMAIN = 'winterhold.example';
const PASSING = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C'];

// id => [name, office, number of professors]. Each department also gets a chair.
const DEPARTMENTS = [
    1  => ['American Studies/Media & Communications', 'R1', 2],
    2  => ['Biological Sciences', 'R2', 2],
    3  => ['Chemistry and Physics', 'R3', 2],
    4  => ['English', 'R4', 3],
    5  => ['History & Philosophy', 'R5', 3],
    6  => ['Mathematics, Computer & Information Science', 'R6', 6],
    7  => ['Modern Languages', 'R7', 1],
    8  => ['Politics, Economics & Law', 'R8', 1],
    9  => ['Psychology', 'R9', 2],
    10 => ['Public Health', 'R10', 2],
    11 => ['Visual Arts', 'R12', 1],
    12 => ['Accounting, Taxation & Business Law', 'R13', 3],
    13 => ['Exceptional Education & Learning', 'R14', 2],
];

const FIRST_NAMES = [
    'Ada', 'Amir', 'Anika', 'Ben', 'Bianca', 'Caleb', 'Carmen', 'Chloe', 'Daniel', 'Dara',
    'Diego', 'Elena', 'Eli', 'Emeka', 'Farah', 'Felix', 'Gemma', 'Hana', 'Hugo', 'Imani',
    'Isaac', 'Ivy', 'Jonas', 'Julia', 'Kai', 'Keiko', 'Lena', 'Liam', 'Lucia', 'Malik',
    'Maya', 'Mei', 'Milo', 'Nadia', 'Noah', 'Nora', 'Omar', 'Oscar', 'Priya', 'Quinn',
    'Rafael', 'Rosa', 'Sami', 'Sofia', 'Tara', 'Theo', 'Uma', 'Victor', 'Yara', 'Zoe',
];
const LAST_NAMES = [
    'Abbott', 'Adeyemi', 'Alvarez', 'Bennett', 'Bergman', 'Castillo', 'Chen', 'Costa', 'Dalton', 'Diaz',
    'Ellis', 'Farrow', 'Fischer', 'Garcia', 'Grant', 'Haddad', 'Hayes', 'Ibarra', 'Ito', 'Jensen',
    'Kapoor', 'Kim', 'Larsen', 'Lopez', 'Marsh', 'Mbeki', 'Moreau', 'Nakamura', 'Novak', 'Okafor',
    'Ortiz', 'Park', 'Patel', 'Quintero', 'Reyes', 'Rossi', 'Santos', 'Shah', 'Silva', 'Tanaka',
    'Tran', 'Underwood', 'Vargas', 'Vega', 'Walsh', 'Weaver', 'Xu', 'Young', 'Zamora', 'Ziegler',
];
const STREETS = ['Maple Ave', 'Oak St', 'Cedar Ln', 'Birch Rd', 'Elm St', 'Lakeview Dr', 'Hillcrest Rd', 'Park Pl'];
const CITIES = [
    ['Albany', 'NY', '12207'], ['Buffalo', 'NY', '14202'], ['Hartford', 'CT', '06103'],
    ['Newark', 'NJ', '07102'], ['Rochester', 'NY', '14604'], ['Stamford', 'CT', '06901'],
];

// ---------------------------------------------------------------- helpers

function pick(array $items): mixed
{
    return $items[mt_rand(0, count($items) - 1)];
}

function chance(int $percent): bool
{
    return mt_rand(1, 100) <= $percent;
}

function randomDate(int $fromYear, int $toYear): string
{
    return mt_rand(1, 12) . '/' . mt_rand(1, 28) . '/' . mt_rand($fromYear, $toYear);
}

function insert(PDO $db, string $table, array $rows): void
{
    foreach (array_chunk($rows, 500) as $chunk) {
        $row = '(' . implode(',', array_fill(0, count($chunk[0]), '?')) . ')';
        $sql = "INSERT INTO `$table` VALUES " . implode(',', array_fill(0, count($chunk), $row));
        $db->prepare($sql)->execute(array_merge(...$chunk));
    }
}

/** True when two time slots share a period and at least one day. */
function overlaps(array $a, array $b): bool
{
    return $a['period'] === $b['period']
        && array_intersect(str_split($a['days']), str_split($b['days'])) !== [];
}

function isFree(array $slot, array $taken): bool
{
    foreach ($taken as $other) {
        if (overlaps($slot, $other)) {
            return false;
        }
    }
    return true;
}

function randomGrade(int $ability): string
{
    // Higher ability shifts the roll towards the front of the list.
    $scale = ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'C-', 'D+', 'D', 'D-', 'F'];
    $roll = (int) round((mt_rand(0, 11) + mt_rand(0, 11)) / 2) - $ability;
    return $scale[max(0, min(11, $roll))];
}

// ------------------------------------------------------- connect and reset

$fresh = in_array('--fresh', $argv, true);
$password = getenv('DEMO_PASSWORD');
if ($password === false || $password === '') {
    fwrite(STDERR, "DEMO_PASSWORD is not set. See .env.example.\n");
    exit(1);
}

$db = new PDO(
    'mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
    getenv('DB_USER'),
    getenv('DB_PASSWORD'),
    [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$hasData = in_array('user', $tables, true)
    && $db->query('SELECT COUNT(*) FROM `user`')->fetchColumn() > 0;
if ($hasData && !$fresh) {
    echo "Database already has data, leaving it alone.\n";
    exit(0);
}

$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($tables as $table) {
    $db->exec("DROP TABLE `$table`");
}
$db->exec('SET FOREIGN_KEY_CHECKS = 1');

function runSqlFile(PDO $db, string $file): void
{
    foreach (preg_split('/;\s*\n/', file_get_contents(__DIR__ . "/$file")) as $statement) {
        if (trim($statement) !== '') {
            $db->exec($statement);
        }
    }
}

runSqlFile($db, 'schema.sql');

// One transaction, so an interrupted run leaves no half-filled database behind.
$db->beginTransaction();
mt_srand(2022);

// ----------------------------------------------------------------- people

$names = [];
foreach (FIRST_NAMES as $first) {
    foreach (LAST_NAMES as $last) {
        $names[] = [$first, $last];
    }
}
shuffle($names);

$users = [];
// Hashed once: every demo account shares the password, and hashing is slow on purpose.
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$logins = [];
$addUser = function (int $id, string $type, int $bornFrom, int $bornTo, ?string $demoEmail = null)
    use (&$names, &$users, &$logins, $passwordHash): array {
    [$first, $last] = array_pop($names);
    [$city, $state, $zip] = pick(CITIES);
    $email = ($demoEmail ?? strtolower("$first.$last")) . '@' . EMAIL_DOMAIN;
    $address = mt_rand(10, 999) . ' ' . pick(STREETS);
    $users[] = [$id, $first, $last, randomDate($bornFrom, $bornTo), $address, $city, $state, $zip, $type];
    $logins[] = [$id, $email, $passwordHash, $type];
    return ['id' => $id, 'name' => "$first $last", 'email' => $email];
};

$admins = [];
$researchers = [];
for ($i = 1; $i <= 3; $i++) {
    $access = $i === 1 ? 'Full Access' : 'Restricted Access';
    $admins[] = [$addUser(1000000 + $i, 'Admin', 1965, 1990, $i === 1 ? 'admin' : null)['id'], $access];
    $researchers[] = [$addUser(3000000 + $i, 'Researcher', 1965, 1990, $i === 1 ? 'researcher' : null)['id'], $access];
}

$faculty = [];
$departmentRows = [];
$departmentFaculty = [];
$professors = [];
$id = 2000000;
foreach (DEPARTMENTS as $deptId => [$deptName, $office, $count]) {
    $chair = $addUser(++$id, 'Faculty', 1955, 1975);
    $faculty[] = [$chair['id'], 'Chair', 'Full-Time'];
    $departmentFaculty[] = [$deptId, $chair['id'], randomDate(2000, 2012), '100%'];
    [$secFirst, $secLast] = array_pop($names);
    $phone = sprintf('(212) 555-01%02d', $deptId);
    $departmentRows[] = [$deptId, $deptName, $chair['id'], $office, $chair['email'], $phone, $chair['name'], "$secFirst $secLast"];

    for ($i = 1; $i <= $count; $i++) {
        // The demo professor is the first one in the computer science department.
        $isDemo = $deptId === 6 && $i === 1;
        $prof = $addUser(++$id, 'Faculty', 1955, 1988, $isDemo ? 'faculty' : null);
        $partTime = $i >= 3 && $i === $count;
        $faculty[] = [$prof['id'], 'Professor', $partTime ? 'Part-Time' : 'Full-Time'];
        $departmentFaculty[] = [$deptId, $prof['id'], randomDate(2005, 2017), $partTime ? '50%' : '100%'];
        $professors[$deptId][] = ['id' => $prof['id'], 'load' => $partTime ? 2 : 4, 'partTime' => $partTime];
    }
}

insert($db, 'user', $users);
insert($db, 'login', $logins);
insert($db, 'administrator', $admins);
insert($db, 'institutional_researcher', $researchers);
insert($db, 'faculty', $faculty);
insert($db, 'department', $departmentRows);
insert($db, 'department_faculty', $departmentFaculty);
runSqlFile($db, 'catalog.sql');
$setTerm = $db->prepare('UPDATE semester SET term_status = ? WHERE semester_id = ?');
$setTerm->execute(['current', CURRENT]);
$setTerm->execute(['registration', REGISTRATION]);
$users = $logins = [];

// ---------------------------------------------------------------- catalog

$courses = [];
foreach ($db->query('SELECT * FROM course ORDER BY course_id') as $row) {
    $number = (int) substr($row['course_id'], -4);
    $courses[$row['course_id']] = [
        'name' => $row['course_name'],
        'credits' => (int) $row['course_credits'],
        'dept' => (int) $row['department_id'],
        'number' => $number,
        'graduate' => $number >= 6000,
        'prereqs' => [],
    ];
}
foreach ($db->query('SELECT * FROM prerequite') as $row) {
    $courses[$row['course_id']]['prereqs'][] = $row['prereq_id'];
}
$majorDept = $db->query('SELECT major_id, department_id FROM major ORDER BY major_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$minorDept = $db->query('SELECT minor_id, department_id FROM minor ORDER BY minor_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$majorCourses = $db->query('SELECT major_id, course_id FROM major_requirements ORDER BY 1, 2')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
$minorCourses = $db->query('SELECT minor_id, course_id FROM minor_requirements ORDER BY 1, 2')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);

$slots = [];
foreach ($db->query("SELECT time_slot_id, ts_day.day_id AS days, period_id AS period FROM time_slot
        JOIN ts_day ON time_slot.day_id = ts_day.time_slot_day
        WHERE ts_day.day_id IN ('MW', 'TR') ORDER BY time_slot_id") as $row) {
    $slots[$row['time_slot_id']] = ['days' => $row['days'], 'period' => $row['period']];
}
$rooms = [
    'Lab' => $db->query("SELECT room_id FROM lab ORDER BY room_id LIMIT 12")->fetchAll(PDO::FETCH_COLUMN),
    'Lecture' => $db->query("SELECT room_id FROM lecture ORDER BY room_id LIMIT 30")->fetchAll(PDO::FETCH_COLUMN),
];

// --------------------------------------------------------------- students

$students = [];
for ($i = 1; $i <= 200; $i++) {
    $isDemo = $i === 1;
    $graduate = !$isDemo && $i > 170;
    // Years completed before Fall 2021: 0 is a freshman, 3 is a senior.
    $year = $isDemo ? 2 : ($graduate ? mt_rand(0, 1) : mt_rand(0, 3));
    $major = $isDemo ? 7 : ($graduate ? mt_rand(15, 20) : mt_rand(1, 14));
    $minor = $isDemo ? 6 : (!$graduate && chance(30) ? mt_rand(1, 11) : null);
    $born = $graduate ? mt_rand(1988, 1998) : 2003 - $year;
    $person = $addUser(5000000 + $i, 'Student', $born, $born, $isDemo ? 'student' : null);
    $students[$person['id']] = [
        'graduate' => $graduate,
        'year' => $year,
        'major' => $major,
        'minor' => $minor,
        'dept' => $majorDept[$major],
        'partTime' => !$isDemo && chance($graduate ? 30 : 12),
        'ability' => $isDemo ? 3 : mt_rand(1, 5),
        // Index into TERMS of the student's first semester.
        'start' => array_search('SEMF' . (2021 - $year), TERMS, true),
        'wanted' => array_fill_keys(array_merge($majorCourses[$major], $minor === null ? [] : $minorCourses[$minor]), true),
        'passed' => [],
        'taken' => [],
        'credits' => 0,
        // Leave the demo student's Fall schedule empty, ready to register.
        'registers' => !$isDemo && chance(40),
    ];
}

/** Courses the student may take next: right level, not taken, prerequisites met. */
function canTake(array $student, string $courseId, array $courses): bool
{
    $course = $courses[$courseId];
    return $course['graduate'] === $student['graduate']
        && !isset($student['taken'][$courseId])
        && array_diff($course['prereqs'], array_keys($student['passed'])) === [];
}

// ----------------------------------------------- semesters, term by term

$sections = [];
$facultyHistory = [];
$enrollments = [];
$attendance = [];
$currentLoad = [];
$crn = 25000;

foreach (TERMS as $termIndex => $term) {
    $active = array_filter($students, fn ($s) => $s['start'] <= $termIndex);

    // Offer the courses that the most students need right now.
    $demand = array_map(fn () => mt_rand(0, 100) / 50, $courses);
    foreach ($active as $student) {
        foreach (array_keys($student['wanted']) as $courseId) {
            if (canTake($student, $courseId, $courses)) {
                $demand[$courseId]++;
            }
        }
    }

    $offered = [];
    $roomTaken = [];
    $sectionNumber = [];
    foreach ($professors as $deptId => $people) {
        $options = array_filter($demand, fn ($c) => $courses[$c]['dept'] === $deptId, ARRAY_FILTER_USE_KEY);
        foreach ($people as $professor) {
            $busy = [];
            for ($n = 0; $n < $professor['load']; $n++) {
                arsort($options);
                $courseId = array_key_first($options);
                $options[$courseId] -= 25;

                do {
                    $slotId = pick(array_keys($slots));
                } while (!isFree($slots[$slotId], $busy));
                $busy[] = $slots[$slotId];

                $kind = str_contains($courses[$courseId]['name'], 'Lab') ? 'Lab' : 'Lecture';
                do {
                    $room = pick($rooms[$kind]);
                } while (isset($roomTaken["$room $slotId"]));
                $roomTaken["$room $slotId"] = true;

                $sectionNumber[$courseId] = ($sectionNumber[$courseId] ?? 0) + 1;
                $offered[$crn] = ['course' => $courseId, 'slot' => $slots[$slotId], 'enrolled' => 0];
                $sections[$crn] = [
                    $crn, $courses[$courseId]['name'], (string) $sectionNumber[$courseId], $professor['id'],
                    $kind === 'Lab' ? 1 : 2, $room, $term, $slotId, SEATS,
                ];
                $facultyHistory[] = [$professor['id'], $crn, $term, $courseId];
                if ($term === CURRENT) {
                    $currentLoad[$professor['id']] = ($currentLoad[$professor['id']] ?? 0) + 1;
                }
                $crn += 5;
            }
        }
    }

    foreach ($active as $studentId => $_) {
        $student = &$students[$studentId];
        if ($term === REGISTRATION && !$student['registers']) {
            continue;
        }
        $target = $student['partTime'] ? mt_rand(1, 2) : ($student['graduate'] ? 3 : 4);
        if ($term === REGISTRATION) {
            $target = mt_rand(1, $target);
        }

        // Required courses first, then easier ones, with some variety.
        $choices = [];
        foreach ($offered as $sectionCrn => $section) {
            if ($section['enrolled'] < SEATS && canTake($student, $section['course'], $courses)) {
                $choices[$sectionCrn] = (isset($student['wanted'][$section['course']]) ? 100 : 0)
                    - $courses[$section['course']]['number'] / 100 + mt_rand(0, 20);
            }
        }
        arsort($choices);

        $busy = [];
        $picked = [];
        foreach (array_keys($choices) as $sectionCrn) {
            $section = $offered[$sectionCrn];
            if (count($picked) === $target) {
                break;
            }
            if (in_array($section['course'], $picked, true) || !isFree($section['slot'], $busy)) {
                continue;
            }
            $picked[] = $section['course'];
            $busy[] = $section['slot'];
            $offered[$sectionCrn]['enrolled']++;

            $grade = match (true) {
                $term === REGISTRATION => null,
                $term === CURRENT => chance(75) ? randomGrade($student['ability']) : null,
                default => randomGrade($student['ability']),
            };
            $enrollments[] = [$studentId, $sectionCrn, $term, $section['course'], $grade];

            if ($term === CURRENT) {
                $student['credits'] += $courses[$section['course']]['credits'];
                foreach (['02/07/2022', '02/14/2022', '02/21/2022', '02/28/2022'] as $date) {
                    $attendance[] = [$studentId, $sectionCrn, chance(90) ? 'Present' : 'Absent', $date];
                }
            }
            if ($grade !== null && in_array($grade, PASSING, true)) {
                $student['passed'][$section['course']] = true;
            }
        }
        foreach ($picked as $courseId) {
            $student['taken'][$courseId] = true;
        }
        unset($student);
    }
}

// ------------------------------------------------------- student records

$rows = [];
$demoProfessor = $professors[6][0]['id'];
foreach ($students as $studentId => $s) {
    $status = $s['partTime'] ? 'Part-Time' : 'Full-Time';
    $prefix = $s['partTime'] ? 'part_time' : 'full_time';
    $joined = '9/1/' . (2021 - $s['year']);
    $rows['student'][] = [$studentId, $s['graduate'] ? 'Graduate' : 'Undergraduate'];
    if ($s['graduate']) {
        $program = in_array($s['major'], [19, 20], true) ? 'Ph.D.' : 'Master';
        $rows['graduate_student'][] = [$studentId, $status, $s['dept']];
        $rows["{$prefix}_graduate_student"][] = [$studentId, $s['credits'], $program, $s['year'] + 1];
    } else {
        $yearName = ['Freshman', 'Sophomore', 'Junior', 'Senior'][$s['year']];
        $rows['undergraduate_student'][] = [$studentId, $yearName, $s['dept'], $status];
        $rows["{$prefix}_undergraduate_student"][] = [$studentId, $s['credits']];
    }
    $rows['student_major'][] = [$s['major'], $studentId, $joined];
    if ($s['minor'] !== null) {
        $rows['student_minor'][] = [$s['minor'], $studentId, $joined];
    }

    $isDemo = $studentId === 5000001;
    $advisor = $isDemo ? $demoProfessor : pick($professors[$s['dept']])['id'];
    $rows['advisor'][] = [$advisor, $studentId, $joined];
    if (!$isDemo && !$s['registers'] && chance(15)) {
        $rows['student_hold'][] = [$studentId, mt_rand(1, 3), mt_rand(1, 3) . '/' . mt_rand(1, 28) . '/2022'];
    }
}
foreach ($professors as $people) {
    foreach ($people as $professor) {
        $rows[$professor['partTime'] ? 'part_time_faculty' : 'full_time_faculty'][] =
            [$professor['id'], $currentLoad[$professor['id']] ?? 0];
    }
}

insert($db, 'user', $users);
insert($db, 'login', $logins);
insert($db, 'student', $rows['student']);
insert($db, 'undergraduate_student', $rows['undergraduate_student']);
insert($db, 'graduate_student', $rows['graduate_student']);
unset($rows['student'], $rows['undergraduate_student'], $rows['graduate_student']);
foreach ($rows as $table => $tableRows) {
    insert($db, $table, $tableRows);
}
insert($db, 'class_section', array_values($sections));
insert($db, 'faculty_history', $facultyHistory);
insert($db, 'student_history', $enrollments);
insert($db, 'attendance', $attendance);
insert($db, 'forgot_pw', [[$logins[5][1]], [$logins[42][1]]]);
$db->commit();

printf(
    "Seeded %d students, %d faculty, %d class sections and %d enrollments.\n",
    count($students), count($faculty), count($sections), count($enrollments)
);
