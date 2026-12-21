<?php
// Builds the database and fills it with ten years of fake university life.
//
//   php seed.php           only if there is no data yet (runs on every start)
//   php seed.php --fresh   DELETES everything first, then rebuilds
//
// Students arrive, pick a major, take the classes they need, and pass, fail,
// change major, leave or graduate. Classes are opened for what students need.
// The random seed is fixed, so every run produces the same data. All people are
// invented and every email uses the reserved .example domain.
//
// The app reads the current and the registration semester from
// semester.term_status. Admins can move both on from the Semester Info page.

declare(strict_types=1);
ini_set('memory_limit', '512M');
require '/var/www/html/PHP/calendar.php';

const FIRST_TERM = 'SEMF2017';
const CURRENT = 'SEMF2026';
const REGISTRATION = 'SEMS2027';

const EMAIL_DOMAIN = 'winterhold.example';
const POINTS = [
    'A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7, 'C+' => 2.3,
    'C' => 2.0, 'C-' => 1.7, 'D+' => 1.3, 'D' => 1.0, 'D-' => 0.7, 'F' => 0.0,
];

// id => [name, office, professors in 2017, professors in 2026]. Each department also has a chair.
const DEPARTMENTS = [
    1  => ['American Studies/Media & Communications', 'R1', 2, 3],
    2  => ['Biological Sciences', 'R2', 3, 4],
    3  => ['Chemistry and Physics', 'R3', 2, 3],
    4  => ['English', 'R4', 3, 4],
    5  => ['History & Philosophy', 'R5', 2, 4],
    6  => ['Mathematics, Computer & Information Science', 'R6', 6, 13],
    7  => ['Modern Languages', 'R7', 2, 3],
    8  => ['Politics, Economics & Law', 'R8', 2, 3],
    9  => ['Psychology', 'R9', 2, 4],
    10 => ['Public Health', 'R10', 2, 3],
    11 => ['Visual Arts', 'R12', 2, 4],
    12 => ['Accounting, Taxation & Business Law', 'R13', 3, 6],
    13 => ['Exceptional Education & Learning', 'R14', 2, 3],
];

// How many of every 100 new students choose each major.
const UNDERGRADUATE_MAJORS = [
    1 => 6, 2 => 12, 3 => 3, 4 => 5, 5 => 4, 6 => 4, 7 => 14, 8 => 6, 9 => 3, 10 => 7, 11 => 14, 12 => 8, 13 => 5, 14 => 9,
];
const GRADUATE_MAJORS = [15 => 28, 16 => 22, 17 => 18, 18 => 14, 19 => 10, 20 => 8];

// Newer courses, and the first semester they were taught.
const ADDED_LATER = [
    'AS3500' => 'SEMF2020', 'CS2300' => 'SEMF2019', 'CS4600' => 'SEMF2018', 'BU4200' => 'SEMF2019',
    'CS5300' => 'SEMF2021', 'PH4600' => 'SEMF2020', 'CS5200' => 'SEMF2023',
];

// ---------------------------------------------------------------- helpers

function pick(array $items): mixed
{
    return $items[mt_rand(0, count($items) - 1)];
}

function chance(float $percent): bool
{
    return mt_rand(1, 1000) <= $percent * 10;
}

/** Picks a key; the values say how likely each one is. */
function pickWeighted(array $weights): int|string
{
    $roll = mt_rand(1, array_sum($weights));
    foreach ($weights as $key => $weight) {
        if (($roll -= $weight) <= 0) {
            return $key;
        }
    }
}

/** A number around 0, mostly between -2 and 2. */
function bell(): float
{
    return (mt_rand(0, 1000) + mt_rand(0, 1000) + mt_rand(0, 1000) + mt_rand(0, 1000) - 2000) / 577;
}

function randomDate(int $fromYear, int $toYear): string
{
    return mt_rand(1, 12) . '/' . mt_rand(1, 28) . '/' . mt_rand($fromYear, $toYear);
}

function insert(PDO $db, string $table, array $rows, string $columns = ''): void
{
    foreach (array_chunk($rows, 500) as $chunk) {
        $row = '(' . implode(',', array_fill(0, count($chunk[0]), '?')) . ')';
        $sql = "INSERT INTO `$table` $columns VALUES " . implode(',', array_fill(0, count($chunk), $row));
        $db->prepare($sql)->execute(array_merge(...$chunk));
    }
}

/** True when none of the taken time slots shares a period and a day with this one. */
function isFree(array $slot, array $taken): bool
{
    foreach ($taken as $other) {
        if ($slot['period'] === $other['period'] && array_intersect($slot['days'], $other['days'])) {
            return false;
        }
    }
    return true;
}

function randomGrade(float $ability, float $difficulty): string
{
    $score = 0.45 + $ability * 0.75 + bell() * 0.65 - $difficulty;
    if (chance($score < -0.9 ? 22 : 1.5)) {
        return 'W';
    }
    $limits = [
        'A' => 1.15, 'A-' => 0.8, 'B+' => 0.5, 'B' => 0.15, 'B-' => -0.1, 'C+' => -0.35,
        'C' => -0.75, 'C-' => -0.9, 'D+' => -1.0, 'D' => -1.15, 'D-' => -1.25,
    ];
    foreach ($limits as $grade => $limit) {
        if ($score >= $limit) {
            return $grade;
        }
    }
    return 'F';
}

function gradePointAverage(array $student, array $courses): float
{
    $points = $credits = 0;
    foreach ($student['best'] as $courseId => $grade) {
        $points += POINTS[$grade] * $courses[$courseId]['credits'];
        $credits += $courses[$courseId]['credits'];
    }
    return $credits ? $points / $credits : 0.0;
}

/** Credits so far. $withCurrent also counts classes that have no grade yet. */
function creditsEarned(array $student, array $courses, bool $withCurrent = false): int
{
    $earned = array_filter($student['best'], fn ($grade) => $grade !== 'F');
    if ($withCurrent) {
        $earned += $student['inProgress'];
    }
    return array_sum(array_map(fn ($id) => $courses[$id]['credits'], array_keys($earned)));
}

/** Required courses the student still has to pass. */
function coursesLeft(array $student): array
{
    return array_diff_key($student['required'], $student['passed']);
}

/** Right level, not passed yet, prerequisites met and not too advanced for the student's year. */
function canTake(array $student, string $courseId, array $courses, int $credits, string $term): bool
{
    $course = $courses[$courseId];
    if ($course['graduate'] !== $student['graduate'] || isset($student['passed'][$courseId])
        || ($course['since'] !== null && termIndex($course['since']) > termIndex($term))) {
        return false;
    }
    foreach ($course['prereqs'] as $prereq) {
        if (!isset($student['passed'][$prereq])) {
            return false;
        }
    }
    return $student['graduate']
        || ($course['number'] < 5000 || $credits >= 64) && ($course['number'] < 4000 || $credits >= 32);
}

function termIndex(string $term): int
{
    return (int) substr($term, 4) * 2 + ($term[3] === 'F' ? 1 : 0);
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
mt_srand(2017);

$terms = [FIRST_TERM];
while (end($terms) !== REGISTRATION) {
    $terms[] = next_semester_id(end($terms));
}
$plans = array_map(semester_plan(...), array_combine($terms, $terms));

// ----------------------------------------------------------------- people

$people = require __DIR__ . '/people.php';
$names = [];
foreach ($people['first'] as $first) {
    foreach ($people['last'] as $last) {
        $names[] = [$first, $last];
    }
}
shuffle($names);

$users = [];
$logins = [];
// Hashed once: every demo account shares the password, and hashing is slow on purpose.
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$addUser = function (int $id, string $type, int $bornFrom, int $bornTo, ?string $demoEmail = null)
    use (&$names, &$users, &$logins, $people, $passwordHash): array {
    [$first, $last] = array_pop($names);
    [$city, $state, $zip] = pick($people['cities']);
    $email = ($demoEmail ?? strtolower("$first.$last")) . '@' . EMAIL_DOMAIN;
    $address = mt_rand(10, 999) . ' ' . pick($people['streets']);
    $users[$id] = [$id, $first, $last, randomDate($bornFrom, $bornTo), $address, $city, $state, $zip, $type];
    $logins[$id] = [$id, $email, $passwordHash, $type];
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
foreach (DEPARTMENTS as $deptId => [$deptName, $office, $atStart, $now]) {
    $chair = $addUser(++$id, 'Faculty', 1955, 1975);
    $faculty[] = [$chair['id'], 'Chair', 'Full-Time'];
    $departmentFaculty[] = [$deptId, $chair['id'], randomDate(2000, 2012), '100%'];
    [$secFirst, $secLast] = array_pop($names);
    $phone = sprintf('(212) 555-01%02d', $deptId);
    $departmentRows[] = [$deptId, $deptName, $chair['id'], $office, $chair['email'], $phone, $chair['name'], "$secFirst $secLast"];

    for ($i = 1; $i <= $now; $i++) {
        // The demo professor is the first one in the computer science department.
        $isDemo = $deptId === 6 && $i === 1;
        // Newer professors joined one after the other between 2018 and 2024
        $joined = $i <= $atStart ? 0 : 2018 + intdiv(6 * ($i - $atStart - 1), max(1, $now - $atStart - 1));
        $prof = $addUser(++$id, 'Faculty', $joined ? 1965 : 1955, $joined ? 1992 : 1985, $isDemo ? 'faculty' : null);
        $partTime = $i >= 3 && $i % 4 === 3;
        $faculty[] = [$prof['id'], 'Professor', $partTime ? 'Part-Time' : 'Full-Time'];
        $departmentFaculty[] = [$deptId, $prof['id'], $joined ? "8/15/$joined" : randomDate(2002, 2016), $partTime ? '50%' : '100%'];
        $professors[$deptId][$prof['id']] = [
            'id' => $prof['id'], 'load' => $partTime ? 2 : 4, 'partTime' => $partTime, 'demo' => $isDemo,
            // One department covers both computer science and mathematics
            'field' => $deptId === 6 ? ($i % 2 ? 'CS' : 'MA') : null,
            'from' => $joined ? termIndex("SEMF$joined") : 0, 'taught' => [],
        ];
    }
}

// Faculty and departments come first, because the catalog refers to them.
insert($db, 'user', array_values($users));
insert($db, 'login', array_values($logins));
insert($db, 'administrator', $admins);
insert($db, 'institutional_researcher', $researchers);
insert($db, 'faculty', $faculty);
insert($db, 'department', $departmentRows);
insert($db, 'department_faculty', $departmentFaculty);
runSqlFile($db, 'catalog.sql');
foreach ($plans as $term => $plan) {
    $status = [CURRENT => 'current', REGISTRATION => 'registration'][$term] ?? null;
    insert($db, 'semester', [[...$plan['row'], $status]]);
    insert($db, 'calendar_event', $plan['events'], '(semester_id, starts_on, ends_on, event_name)');
}
$demoEmails = array_column($logins, 1);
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
        'lab' => str_contains($row['course_name'], 'Lab'),
        'seats' => match (true) { $number >= 6000 => 16, $number >= 5000 => 20, $number >= 4000 => 24, $number >= 3000 => 26, default => 28 },
        'since' => ADDED_LATER[$row['course_id']] ?? null,
        'difficulty' => bell() * 0.12 + (preg_match('/^(MA|CP|CS|BS)/', $row['course_id']) && $number < 6000 ? 0.18 : 0),
        'prereqs' => [],
    ];
}
foreach ($db->query('SELECT * FROM prerequite') as $row) {
    $courses[$row['course_id']]['prereqs'][] = $row['prereq_id'];
}
$group = PDO::FETCH_GROUP | PDO::FETCH_COLUMN;
$majorInfo = $db->query('SELECT major_id, department_id, number_of_credits FROM major')->fetchAll(PDO::FETCH_UNIQUE);
$majorCourses = $db->query('SELECT major_id, course_id FROM major_requirements ORDER BY 1, 2')->fetchAll($group);
$minorCourses = $db->query('SELECT minor_id, course_id FROM minor_requirements ORDER BY 1, 2')->fetchAll($group);

/** Required courses plus their prerequisites, with how many later courses each one opens up. */
$requirements = function (int $major, ?int $minor) use ($majorCourses, $minorCourses, &$courses): array {
    $required = array_fill_keys([...$majorCourses[$major], ...($minor ? $minorCourses[$minor] : [])], 0);
    for ($queue = array_keys($required); $id = array_shift($queue);) {
        foreach ($courses[$id]['prereqs'] as $prereq) {
            if (!isset($required[$prereq])) {
                $required[$prereq] = 0;
                $queue[] = $prereq;
            }
        }
    }
    $count = function (string $id) use (&$count, $required, &$courses): int {
        $next = array_filter(array_keys($required), fn ($other) => in_array($id, $courses[$other]['prereqs'], true));
        return $next ? 1 + max(array_map($count, $next)) : 0;
    };
    foreach ($required as $id => $_) {
        $required[$id] = $count($id);
    }
    return $required;
};
// Electives. The ones no program requires take turns, so each fills up when it is offered.
$required = array_fill_keys(array_merge(...$majorCourses, ...$minorCourses), true);
$elective = fn (string $id): bool => !$courses[$id]['graduate'] && !$courses[$id]['lab']
    && ($courses[$id]['number'] < 4900 || !isset($required[$id]));
$electives = array_values(array_filter(array_keys($courses), $elective));
$optional = array_values(array_filter($electives, fn ($id) => !isset($required[$id])));
shuffle($optional);

$slots = [];
foreach ($db->query("SELECT time_slot_id, ts_day.day_id AS days, period_id AS period FROM time_slot
        JOIN ts_day ON time_slot.day_id = ts_day.time_slot_day
        WHERE ts_day.day_id IN ('MW', 'TR', 'MWF') ORDER BY time_slot_id") as $row) {
    $popular = [1 => 6, 2 => 18, 3 => 20, 4 => 20, 5 => 16, 6 => 12, 7 => 8][(int) substr($row['period'], -1)];
    $slots[$row['time_slot_id']] = [
        'days' => str_split($row['days']), 'period' => $row['period'],
        'evening' => (int) substr($row['period'], -1) >= 6,
        'weight' => $popular * ($row['days'] === 'MWF' ? 1 : 4),
    ];
}
$rooms = [
    'Lab' => $db->query('SELECT room_id FROM lab ORDER BY room_id LIMIT 12')->fetchAll(PDO::FETCH_COLUMN),
    'Lecture' => $db->query('SELECT room_id FROM lecture ORDER BY room_id LIMIT 40')->fetchAll(PDO::FETCH_COLUMN),
];

// --------------------------------------------------------- ten years, term by term

$students = [];
$newStudent = function (string $term, bool $graduate) use (&$students, $addUser, $requirements, $majorInfo): void {
    $year = (int) substr($term, 4);
    $major = pickWeighted($graduate ? GRADUATE_MAJORS : UNDERGRADUATE_MAJORS);
    $minor = !$graduate && chance(25) ? mt_rand(1, 11) : null;
    $age = $graduate ? mt_rand(22, 38) : (chance(85) ? 18 : mt_rand(19, 32));
    $person = $addUser(5000001 + count($students), 'Student', $year - $age, $year - $age);
    $students[$person['id']] = [
        'graduate' => $graduate, 'major' => $major, 'minor' => $minor, 'dept' => $majorInfo[$major]['department_id'],
        'partTime' => chance($graduate ? 40 : 13), 'ability' => bell() + ($graduate ? 0.7 : 0),
        'required' => $requirements($major, $minor), 'needs' => (int) $majorInfo[$major]['number_of_credits'],
        'start' => $term, 'majorSince' => $term, 'terms' => 0, 'status' => 'Active', 'statusDate' => null,
        'best' => [], 'passed' => [], 'inProgress' => [], 'load' => 0, 'hold' => null, 'finishing' => false,
    ];
};

$sections = [];
$facultyHistory = [];
$enrollments = [];
$attendance = [];
$currentLoad = [];
$waiting = [];   // course => semesters since students first asked for it
$crn = 25000;

foreach ($terms as $term) {
    $index = termIndex($term);
    if ($term === REGISTRATION) {
        // New students are admitted later; only current students register now
    } elseif ($term[3] === 'F') {
        for ($i = mt_rand(155, 170) + ($index - termIndex(FIRST_TERM)); $i > 0; $i--) {
            $newStudent($term, false);
        }
        for ($i = mt_rand(40, 46); $i > 0; $i--) {
            $newStudent($term, true);
        }
    } else {
        for ($i = mt_rand(18, 26); $i > 0; $i--) {
            $newStudent($term, chance(35));
        }
    }

    $available = array_values(array_filter($optional, fn ($id) => $courses[$id]['since'] === null || termIndex($courses[$id]['since']) <= $index));
    $featured = [];
    for ($i = 0; $i < 12; $i++) {
        $featured[] = $available[($index * 12 + $i) % count($available)];
    }

    // What does everybody want to take?
    $active = array_filter($students, fn ($s) => $s['status'] === 'Active' && !$s['finishing']
        && ($term !== REGISTRATION || (!$s['hold'] && chance(88))));
    $wishes = [];
    $demand = [];
    foreach ($active as $studentId => $student) {
        $credits = creditsEarned($student, $courses, true);
        $left = coursesLeft($student);
        $size = $student['graduate'] ? 3 : 4;
        $target = $student['partTime'] ? mt_rand(1, 2) : (chance(12) ? $size - 1 : $size);
        // Nobody takes more than they need for the degree
        $target = min($target, max(count($left), (int) ceil(($student['needs'] - $credits) / $size)));
        $wish = [];
        foreach ($left as $courseId => $opens) {
            if (canTake($student, $courseId, $courses, $credits, $term)) {
                $wish[$courseId] = 100 + 12 * $opens - $courses[$courseId]['number'] / 200 + mt_rand(0, 12);
            }
        }
        for ($i = 0; $i < 14; $i++) {
            $courseId = $student['graduate'] ? array_rand($courses) : pick($i < 10 ? $featured : $electives);
            if (!isset($wish[$courseId]) && canTake($student, $courseId, $courses, $credits, $term)
                && ($courses[$courseId]['number'] < 4000 || $courses[$courseId]['dept'] === $student['dept'])) {
                $wish[$courseId] = 60 - ($courses[$courseId]['dept'] === $student['dept'] ? 0 : 15) + mt_rand(0, 20);
            }
        }
        arsort($wish);
        $wishes[$studentId] = ['target' => $target, 'credits' => $credits, 'courses' => $wish];
        // Students close to graduating count more, so their last courses are offered
        $weight = count($left) <= 6 ? 1.5 : 1;
        foreach (array_slice(array_keys($wish), 0, $target + 1) as $courseId) {
            $demand[$courseId] = ($demand[$courseId] ?? 0) + $weight;
        }
    }

    // Open classes for it, as far as the professors have time.
    $offered = [];
    $byCourse = [];
    $roomTaken = [];
    foreach ($professors as $deptId => &$team) {
        $wanted = array_filter($demand, fn ($c) => $courses[$c]['dept'] === $deptId, ARRAY_FILTER_USE_KEY);
        $load = $busy = $teaching = [];
        foreach ($wanted as $courseId => $_) {
            $waiting[$courseId] = ($waiting[$courseId] ?? -1) + 1;
        }
        while ($wanted) {
            // Most wanted first, but a small course gets its turn after a few semesters
            $score = [];
            foreach ($wanted as $courseId => $count) {
                $score[$courseId] = $count + 8 * $waiting[$courseId];
            }
            arsort($score);
            $courseId = array_key_first($score);
            $course = $courses[$courseId];
            $free = array_filter($team, fn ($p) => $p['from'] <= $index && ($load[$p['id']] ?? 0) < $p['load']);
            if (!$free) {
                break;
            }
            $enough = $waiting[$courseId] > 2 ? 4 : ($course['graduate'] ? 5 : 9);
            if ($wanted[$courseId] < $enough) {
                unset($wanted[$courseId]);
                continue;
            }
            $waiting[$courseId] = 0;
            // Professors keep teaching the courses they know, at most two classes of each
            $rank = fn ($p) => [
                $p['field'] !== null && !str_starts_with($courseId, $p['field']),
                ($teaching[$p['id']][$courseId] ?? 0) >= 2,
                -min(6, $p['taught'][$courseId] ?? 0),
                $load[$p['id']] ?? 0,
                !$p['demo'],
            ];
            uasort($free, fn ($a, $b) => $rank($a) <=> $rank($b));
            $professorId = array_key_first($free);
            $teaching[$professorId][$courseId] = ($teaching[$professorId][$courseId] ?? 0) + 1;
            $wanted[$courseId] -= $course['seats'];

            $open = array_filter($slots, fn ($s) => isFree($s, $busy[$professorId] ?? []));
            $evening = array_filter($open, fn ($s) => $s['evening'] === $course['graduate'] || !$course['graduate']);
            $weights = array_column(array_map(fn ($id, $s) => [$id, $s['weight']], array_keys($evening ?: $open), $evening ?: $open), 1, 0);
            $kind = $course['lab'] ? 'Lab' : 'Lecture';
            do {
                $slotId = pickWeighted($weights);
                $room = pick($rooms[$kind]);
                $key = $room . $slots[$slotId]['period'];
            } while (!isFree($slots[$slotId], $roomTaken[$key] ?? []));
            $roomTaken[$key][] = $slots[$slotId];
            $busy[$professorId][] = $slots[$slotId];
            $load[$professorId] = ($load[$professorId] ?? 0) + 1;
            $team[$professorId]['taught'][$courseId] = ($team[$professorId]['taught'][$courseId] ?? 0) + 1;

            $byCourse[$courseId][] = $crn;
            $offered[$crn] = ['slot' => $slots[$slotId], 'enrolled' => 0, 'graded' => $team[$professorId]['demo'] ? $load[$professorId] === 1 : chance(75)];
            $sections[$crn] = [
                $crn, $course['name'], (string) count($byCourse[$courseId]), $professorId,
                $kind === 'Lab' ? 1 : 2, $room, $term, $slotId, $course['seats'],
            ];
            $facultyHistory[] = [$professorId, $crn, $term, $courseId];
            $crn += 5;
        }
        if ($term === CURRENT) {
            $currentLoad += $load;
        }
    }
    unset($team);

    // Seniors register first.
    uasort($wishes, fn ($a, $b) => $b['credits'] <=> $a['credits']);
    foreach ($wishes as $studentId => $wish) {
        $student = &$students[$studentId];
        $busy = [];
        $results = [];
        foreach (array_keys($wish['courses']) as $courseId) {
            if (count($results) >= $wish['target']) {
                break;
            }
            $options = $byCourse[$courseId] ?? [];
            shuffle($options);
            foreach ($options as $option) {
                if ($offered[$option]['enrolled'] < $courses[$courseId]['seats'] && isFree($offered[$option]['slot'], $busy)) {
                    $offered[$option]['enrolled']++;
                    $busy[] = $offered[$option]['slot'];
                    $grade = $term === REGISTRATION || ($term === CURRENT && !$offered[$option]['graded'])
                        ? null : randomGrade($student['ability'], $courses[$courseId]['difficulty']);
                    $results[$courseId] = $grade;
                    $enrollments[] = [$studentId, $option, $term, $courseId, $grade];
                    if ($term === CURRENT) {
                        $student['classes'][] = $option;
                        $student['load'] += $courses[$courseId]['credits'];
                    }
                    break;
                }
            }
        }
        if ($term !== REGISTRATION) {
            $student['terms']++;
        }
        foreach ($results as $courseId => $grade) {
            if ($grade === null) {
                if ($term === CURRENT) {
                    $student['inProgress'][$courseId] = true;
                    $student['passed'][$courseId] = true;
                }
            } elseif ($grade !== 'W') {
                if (!isset($student['best'][$courseId]) || POINTS[$grade] > POINTS[$student['best'][$courseId]]) {
                    $student['best'][$courseId] = $grade;
                }
                if (POINTS[$grade] >= POINTS['C']) {
                    $student['passed'][$courseId] = true;
                }
            }
        }
        unset($student);
    }

    if ($term === REGISTRATION) {
        break;
    }
    // A class nobody took was cancelled.
    foreach ($offered as $empty => $class) {
        if ($class['enrolled'] === 0) {
            unset($sections[$empty]);
        }
    }

    // Who graduates, leaves, changes major or gets a hold?
    $ended = $plans[$term]['row'][4];
    foreach (array_keys($active) as $studentId) {
        $student = &$students[$studentId];
        $gpa = gradePointAverage($student, $courses);
        $done = !coursesLeft($student) && creditsEarned($student, $courses, true) >= $student['needs'];
        if ($term === CURRENT) {
            // Grades are not final yet, so nobody has graduated
            $student['finishing'] = $done;
            if (!$done && ($gpa < 2.0 || chance(4))) {
                $opened = date_create($plans[CURRENT]['row'][3])->modify('+' . mt_rand(20, 90) . ' days')->format('n/j/Y');
                $student['hold'] = [$gpa < 2.0 ? 1 : pickWeighted([2 => 1, 3 => 5]), $opened];
            }
        } elseif ($done) {
            [$student['status'], $student['statusDate']] = ['Graduated', $ended];
        } elseif (chance(match (true) {
            $student['terms'] >= 14 => 60,
            $gpa < 2.0 && $student['terms'] > 1 => 35,
            $student['graduate'] => 3,
            $student['terms'] <= 2 => 6,
            default => 2.5,
        })) {
            [$student['status'], $student['statusDate']] = ['Left', $ended];
        } elseif (!$student['graduate'] && $student['terms'] <= 4 && chance(4)) {
            $student['major'] = pickWeighted(UNDERGRADUATE_MAJORS);
            $student['majorSince'] = $term;
            $student['dept'] = $majorInfo[$student['major']]['department_id'];
            $student['required'] = $requirements($student['major'], $student['minor']);
        }
        unset($student);
    }
}

// Students who found no class at all never really started.
$enrolled = array_flip(array_column($enrollments, 0));
$students = array_intersect_key($students, $enrolled);
$users = array_intersect_key($users, $enrolled);
$logins = array_intersect_key($logins, $enrolled);

// ---------------------------------------------------------- demo accounts

$gpas = array_map(fn ($s) => gradePointAverage($s, $courses), $students);
$credits = array_map(fn ($s) => creditsEarned($s, $courses), $students);
$pickDemo = function (string $email, callable $test) use (&$students, &$logins, $gpas, $credits): int {
    foreach ($students as $studentId => $s) {
        if (!str_contains($s['demo'] ?? '', '@') && $test($s, $gpas[$studentId], $credits[$studentId])) {
            $logins[$studentId][1] = $students[$studentId]['demo'] = "$email@" . EMAIL_DOMAIN;
            return $studentId;
        }
    }
    throw new RuntimeException("No student fits the demo account $email.");
};
$studying = fn ($s) => $s['status'] === 'Active' && !$s['graduate'] && !$s['partTime'] && $s['load'] >= 12;
$demoStudent = $pickDemo('student', fn ($s, $gpa, $credits) => $studying($s) && $s['major'] === 7 && $s['minor']
    && !$s['hold'] && !$s['finishing'] && $gpa >= 3.1 && $credits >= 48 && $credits <= 80);
$pickDemo('senior', fn ($s, $gpa) => $s['finishing'] && !$s['graduate'] && !$s['partTime'] && $s['load'] >= 8 && $gpa >= 3.2);
$pickDemo('struggling', fn ($s, $gpa, $credits) => $studying($s) && $s['hold'] && $s['hold'][0] === 1 && $gpa >= 1.5
    && $credits >= 24 && in_array('F', $s['best'], true));
$pickDemo('freshman', fn ($s) => $studying($s) && $s['terms'] === 1 && !$s['hold']);
$pickDemo('graduate', fn ($s, $gpa) => $s['graduate'] && $s['status'] === 'Active' && !$s['partTime'] && $s['terms'] >= 3 && !$s['hold'] && $gpa >= 3.3);
$pickDemo('alumni', fn ($s, $gpa) => !$s['graduate'] && $s['status'] === 'Graduated' && $gpa >= 3.4);
// Leave the demo student's next schedule empty, ready to register.
$enrollments = array_values(array_filter($enrollments, fn ($e) => $e[0] !== $demoStudent || $e[2] !== REGISTRATION));

// ------------------------------------------------------- student records

$rows = [];
$when = fn (string $term): string => $plans[$term]['row'][3];
$weeks = [];
for ($week = 0; $week < 16; $week++) {
    $monday = semester_start(CURRENT)->modify("+$week weeks");
    if ($week !== 13) {   // Thanksgiving
        $weeks[] = [$monday->format('m/d/Y'), $monday->modify('+1 day')->format('m/d/Y')];
    }
}
$slotDays = array_column(array_map(fn ($s) => [$s[0], $slots[$s[7]]['days'][0] === 'T' ? 1 : 0], $sections), 1, 0);

foreach ($students as $studentId => $s) {
    $status = $s['partTime'] ? 'Part-Time' : 'Full-Time';
    $prefix = $s['partTime'] ? 'part_time' : 'full_time';
    $rows['student'][] = [$studentId, $s['graduate'] ? 'Graduate' : 'Undergraduate', $s['status'], $s['statusDate']];
    if ($s['graduate']) {
        $program = in_array($s['major'], [19, 20], true) ? 'Ph.D.' : 'Master';
        $rows['graduate_student'][] = [$studentId, $status, $s['dept']];
        $rows["{$prefix}_graduate_student"][] = [$studentId, $s['load'], $program, intdiv(max(0, $s['terms'] - 1), 2) + 1];
    } else {
        $yearName = ['Freshman', 'Sophomore', 'Junior', 'Senior'][min(3, intdiv($credits[$studentId], 30))];
        $rows['undergraduate_student'][] = [$studentId, $yearName, $s['dept'], $status];
        $rows["{$prefix}_undergraduate_student"][] = [$studentId, $s['load']];
    }
    $rows['student_major'][] = [$s['major'], $studentId, $when($s['majorSince'])];
    if ($s['minor'] !== null) {
        $rows['student_minor'][] = [$s['minor'], $studentId, $when($s['start'])];
    }
    if ($s['status'] !== 'Active') {
        continue;
    }
    $advisors = array_filter($professors[$s['dept']], fn ($p) => $p['from'] <= termIndex($s['majorSince']) && !$p['partTime']);
    $rows['advisor'][] = [$studentId === $demoStudent ? array_key_first($professors[6]) : array_rand($advisors), $studentId, $when($s['majorSince'])];
    if ($s['hold']) {
        $rows['student_hold'][] = [$studentId, ...$s['hold']];
    }
    foreach ($s['classes'] ?? [] as $class) {
        $present = max(60, min(98, 88 + (int) ($s['ability'] * 7)));
        foreach ($weeks as $days) {
            $attendance[] = [$studentId, $class, chance($present) ? 'Present' : 'Absent', $days[$slotDays[$class]]];
        }
    }
}
foreach ($professors as $team) {
    foreach ($team as $professor) {
        $rows[$professor['partTime'] ? 'part_time_faculty' : 'full_time_faculty'][] = [$professor['id'], $currentLoad[$professor['id']] ?? 0];
    }
}

insert($db, 'user', array_values($users));
insert($db, 'login', array_values($logins));
foreach (['student', 'undergraduate_student', 'graduate_student'] as $table) {
    insert($db, $table, $rows[$table]);
    unset($rows[$table]);
}
foreach ($rows as $table => $tableRows) {
    insert($db, $table, $tableRows);
}
insert($db, 'class_section', array_values($sections));
insert($db, 'faculty_history', array_values(array_filter($facultyHistory, fn ($row) => isset($sections[$row[1]]))));
insert($db, 'student_history', $enrollments);
insert($db, 'attendance', $attendance);
insert($db, 'forgot_pw', [[$logins[array_key_last($logins)][1]], [$demoEmails[8]]]);
$db->commit();

printf(
    "Seeded %d students, %d faculty, %d class sections, %d enrollments and %d attendance records.\n",
    count($students), count($faculty), count($sections), count($enrollments), count($attendance)
);
