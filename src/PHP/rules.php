<?php
// The university's rules, in one place: semesters, grades, registration,
// class scheduling, majors, new accounts and deletes. Loaded by auth.php.
//
// Functions that can refuse a request return a list of reasons. An empty list
// means it worked.

const GRADE_POINTS = [
    'A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7, 'C+' => 2.3,
    'C' => 2.0, 'C-' => 1.7, 'D+' => 1.3, 'D' => 1.0, 'D-' => 0.7, 'F' => 0.0,
];
const PASSING_GRADE = 'C';       // a lower grade can be retaken
const MAX_CLASSES = 4;           // per student, per semester
const FIRST_GRADUATE_COURSE = 6000;

// -------------------------------------------------------------- semesters

/** The semester marked 'current' or 'registration' in the semester table. */
function term(PDO $db, string $status): array
{
    static $terms = [];
    return $terms[$status] ??= db_run($db, 'select * from semester where term_status = ?', [$status])->fetch(PDO::FETCH_ASSOC)
        ?: throw new RuntimeException("No semester is marked '$status'.");
}

/** Turns "Fall22" into "Fall 2022". */
function term_label(array $semester): string
{
    return rtrim($semester['semester_name'], '0123456789') . ' ' . $semester['semester_year'];
}

/** Grades that professors still have to enter for the current semester. */
function missing_grades(PDO $db): int
{
    return (int) db_run($db, 'select count(*) from student_history where grade is null and semester_id = ?', [term($db, 'current')['semester_id']])->fetchColumn();
}

/**
 * Ends the current semester. The registration semester becomes the current one,
 * and a new one opens with the classes of the same season a year earlier.
 * Students who completed their degree graduate.
 */
function start_next_semester(PDO $db): array
{
    [$ending, $starting] = [term($db, 'current'), term($db, 'registration')];
    if ($missing = missing_grades($db)) {
        return ["$missing grades are still missing for " . term_label($ending) . '.'];
    }
    $plan = semester_plan(next_semester_id($starting['semester_id']));
    $new = $plan['row'][0];
    $yearBefore = substr($new, 0, 4) . ((int) substr($new, 4) - 1);

    return attempt($db, function () use ($db, $ending, $starting, $plan, $new, $yearBefore): void {
        // Fails when somebody else has just done the same
        if (!db_run($db, "update semester set term_status = null where semester_id = ? and term_status = 'current'", [$ending['semester_id']])->rowCount()) {
            throw new PDOException('The semester has already changed.');
        }
        db_run($db, "update semester set term_status = 'current' where semester_id = ?", [$starting['semester_id']]);
        db_run($db, "insert into semester values (?, ?, ?, ?, ?, ?, ?, ?, 'registration')", $plan['row']);
        foreach ($plan['events'] as $event) {
            db_run($db, 'insert into calendar_event (semester_id, starts_on, ends_on, event_name) values (?, ?, ?, ?)', $event);
        }

        $crn = $db->query('select max(crn) from class_section')->fetchColumn();
        db_run($db, 'insert into class_section (crn, course_name, section, faculty_id, building_id, room_id, semester_id, time_slot_id, available_seats)
            select ? + 5 * row_number() over (order by crn), course_name, section, faculty_id, building_id, room_id, ?, time_slot_id, available_seats
            from class_section where semester_id = ?', [$crn, $new, $yearBefore]);
        db_run($db, 'insert into faculty_history (faculty_id, crn, semester_id, course_id)
            select faculty_id, crn, semester_id, course_id from class_section
            inner join course on course.course_name = class_section.course_name where semester_id = ?', [$new]);

        foreach ($db->query("select student_id from student where student_status = 'Active'")->fetchAll(PDO::FETCH_COLUMN) as $studentId) {
            $record = academic_record($db, $studentId);
            if (degree_complete($db, $studentId, $record)) {
                db_run($db, "update student set student_status = 'Graduated', status_date = ? where student_id = ?", [$ending['semester_end_time'], $studentId]);
                db_run($db, 'delete from student_history where student_id = ? and semester_id = ?', [$studentId, $starting['semester_id']]);
                db_run($db, 'delete from advisor where student_id = ?', [$studentId]);
                db_run($db, 'delete from student_hold where student_id = ?', [$studentId]);
            }
            $year = ['Freshman', 'Sophomore', 'Junior', 'Senior'][min(3, intdiv($record['credits'], 30))];
            db_run($db, 'update undergraduate_student set student_year = ? where student_id = ?', [$year, $studentId]);
        }
    }, 'The semester could not be changed. Reload the page and try again.');
}

// ----------------------------------------------------------------- grades

function meets_grade(?string $grade, string $minimum): bool
{
    return isset(GRADE_POINTS[$grade ?? '']) && GRADE_POINTS[$grade] >= GRADE_POINTS[$minimum];
}

/**
 * Everything finished before the current semester. When a course was taken more
 * than once, only the best grade counts. The GPA is weighted by credits. A 'W'
 * is a withdrawal and counts for nothing.
 */
function academic_record(PDO $db, mixed $studentId): array
{
    $rows = db_run($db, "select student_history.course_id, grade, course_credits from student_history
        inner join semester on semester.semester_id = student_history.semester_id
        inner join course on course.course_id = student_history.course_id
        where term_status is null and grade <> 'W' and student_id = ?", [$studentId])->fetchAll(PDO::FETCH_ASSOC);

    $best = $credits = [];
    foreach ($rows as $row) {
        $id = $row['course_id'];
        $credits[$id] = (int) $row['course_credits'];
        if (!isset($best[$id]) || GRADE_POINTS[$row['grade']] > GRADE_POINTS[$best[$id]]) {
            $best[$id] = $row['grade'];
        }
    }
    $points = $earned = 0;
    foreach ($best as $id => $grade) {
        $points += GRADE_POINTS[$grade] * $credits[$id];
        $earned += $grade === 'F' ? 0 : $credits[$id];
    }
    $attempted = array_sum($credits);
    return ['gpa' => $attempted ? $points / $attempted : 0.0, 'credits' => $earned, 'grades' => $best];
}

/** True when every major and minor requirement is met and there are enough credits. */
function degree_complete(PDO $db, mixed $studentId, array $record): bool
{
    $needed = db_run($db, 'select number_of_credits from major inner join student_major using (major_id) where student_id = ?', [$studentId])->fetchColumn();
    if (!$needed || $record['credits'] < $needed) {
        return false;
    }
    $requirements = db_run($db, 'select course_id, min_grade from major_requirements inner join student_major using (major_id) where student_id = ?
        union all
        select course_id, min_grade from minor_requirements inner join student_minor using (minor_id) where student_id = ?', [$studentId, $studentId]);
    foreach ($requirements as $required) {
        if (!meets_grade($record['grades'][$required['course_id']] ?? null, $required['min_grade'] ?? PASSING_GRADE)) {
            return false;
        }
    }
    return true;
}

// ------------------------------------------------------------ class times

/** True when two time slots share a day and their hours overlap. */
function slots_overlap(PDO $db, string $a, string $b): bool
{
    static $slots = null;
    $slots ??= $db->query('select time_slot_id, ts_day.day_id, period_start, period_end from time_slot
        inner join ts_day on time_slot.day_id = ts_day.time_slot_day
        inner join period on time_slot.period_id = period.period_id')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    if ($a === $b) {
        return true;
    }
    if (!isset($slots[$a], $slots[$b]) || !array_intersect(str_split($slots[$a]['day_id']), str_split($slots[$b]['day_id']))) {
        return false;
    }
    return strtotime($slots[$a]['period_start']) < strtotime($slots[$b]['period_end'])
        && strtotime($slots[$b]['period_start']) < strtotime($slots[$a]['period_end']);
}

/** The first of these classes that meets at the same time as the slot, or null. */
function clashing_class(PDO $db, string $slot, array $classes): ?array
{
    foreach ($classes as $class) {
        if (slots_overlap($db, $slot, $class['time_slot_id'])) {
            return $class;
        }
    }
    return null;
}

/** Free seats in a class. Counted from the enrollments, so it cannot drift. */
function seats_left(PDO $db, mixed $crn, mixed $capacity): int
{
    static $enrolled = null;
    $enrolled ??= $db->query('select crn, count(*) from student_history group by crn')->fetchAll(PDO::FETCH_KEY_PAIR);
    return max(0, $capacity - ($enrolled[$crn] ?? 0));
}

// ----------------------------------------------------------- registration

function register_student(PDO $db, mixed $studentId, mixed $crn): array
{
    $db->beginTransaction();
    // Lock the student and the class, so two requests cannot take the last seat
    $type = db_run($db, 'select student_type from student where student_id = ? for update', [$studentId])->fetchColumn();
    $class = db_run($db, 'select * from class_section where crn = ? for update', [$crn])->fetch(PDO::FETCH_ASSOC);
    $problems = $type && $class ? registration_problems($db, $studentId, $type, $class) : ['Student or class not found.'];
    if (!$problems) {
        db_run($db, 'insert into student_history (student_id, crn, semester_id, course_id)
            select ?, crn, semester_id, course_id from class_section
            inner join course on course.course_name = class_section.course_name where crn = ?', [$studentId, $crn]);
    }
    $db->commit();
    return $problems;
}

function registration_problems(PDO $db, mixed $studentId, string $type, array $class): array
{
    $registration = term($db, 'registration');
    if ($class['semester_id'] !== $registration['semester_id']) {
        return ['Registration is only open for ' . term_label($registration) . '.'];
    }
    $courseId = db_run($db, 'select course_id from course where course_name = ?', [$class['course_name']])->fetchColumn();
    $problems = [];

    if (db_run($db, 'select student_status from student where student_id = ?', [$studentId])->fetchColumn() !== 'Active') {
        $problems[] = 'Only current students can register.';
    }
    if (db_run($db, 'select 1 from student_hold where student_id = ?', [$studentId])->fetchColumn()) {
        $problems[] = 'Student has a hold, cannot register for a class.';
    }
    $graduateCourse = (int) substr($courseId, -4) >= FIRST_GRADUATE_COURSE;
    if ($graduateCourse !== ($type === 'Graduate')) {
        $problems[] = $graduateCourse
            ? 'Cannot take a graduate course as an undergraduate student.'
            : 'Cannot take an undergraduate course as a graduate student.';
    }
    if (db_run($db, 'select count(*) from student_history where crn = ?', [$class['crn']])->fetchColumn() >= $class['available_seats']) {
        $problems[] = 'This class is full.';
    }

    $history = db_run($db, 'select student_history.*, term_status, class_section.course_name, time_slot_id from student_history
        inner join semester on semester.semester_id = student_history.semester_id
        inner join class_section on class_section.crn = student_history.crn
        where student_id = ?', [$studentId])->fetchAll(PDO::FETCH_ASSOC);
    $schedule = array_filter($history, fn ($row) => $row['term_status'] === 'registration');
    $earlier = array_filter($history, fn ($row) => $row['term_status'] !== 'registration');

    if (count($schedule) >= MAX_CLASSES) {
        $problems[] = 'The schedule is full. The limit is ' . MAX_CLASSES . ' classes.';
    }
    if (in_array($courseId, array_column($schedule, 'course_id'), true)) {
        $problems[] = 'This course is already on the schedule.';
    } elseif ($clash = clashing_class($db, $class['time_slot_id'], $schedule)) {
        $problems[] = "Time conflict with {$clash['course_name']}.";
    }

    // A course with no grade yet counts as in progress, but only this semester
    $has = function (string $id, string $minimum) use ($earlier): bool {
        foreach ($earlier as $row) {
            $inProgress = $row['grade'] === null && $row['term_status'] === 'current';
            if ($row['course_id'] === $id && ($inProgress || meets_grade($row['grade'], $minimum))) {
                return true;
            }
        }
        return false;
    };
    if ($has($courseId, PASSING_GRADE)) {
        $problems[] = 'Course already passed or in progress. It can only be retaken after a grade below ' . PASSING_GRADE . '.';
    }
    foreach (db_run($db, 'select prereq_id, minimum_grade from prerequite where course_id = ?', [$courseId]) as $prereq) {
        $minimum = $prereq['minimum_grade'] ?? PASSING_GRADE;
        if (!$has($prereq['prereq_id'], $minimum)) {
            $problems[] = "Prerequisite not met: {$prereq['prereq_id']} with a $minimum or better.";
        }
    }
    return $problems;
}

/** Only a class from the open registration term can be dropped, never past grades. */
function drop_student(PDO $db, mixed $studentId, mixed $crn): array
{
    $registration = term($db, 'registration');
    $dropped = db_run($db, 'delete from student_history where student_id = ? and crn = ? and semester_id = ?',
        [$studentId, $crn, $registration['semester_id']])->rowCount();
    return $dropped ? [] : ['This class is not on the ' . term_label($registration) . ' schedule.'];
}

// ------------------------------------------------------------- scheduling

/** Classes a professor may teach per semester. Chairs do not teach. */
function teaching_limit(PDO $db, mixed $facultyId): int
{
    $row = db_run($db, 'select f_rank, faculty_type from faculty where faculty_id = ?', [$facultyId])->fetch(PDO::FETCH_ASSOC);
    return match (true) {
        !$row, $row['f_rank'] === 'Chair' => 0,
        $row['faculty_type'] === 'Part-Time' => 2,
        default => 4,
    };
}

/** Classes in the registration term, for one professor or one room. */
function scheduled_classes(PDO $db, string $column, mixed $value, mixed $exceptCrn = 0): array
{
    $sql = [
        'faculty_id' => 'select * from class_section where semester_id = ? and crn <> ? and faculty_id = ?',
        'room_id' => 'select * from class_section where semester_id = ? and crn <> ? and room_id = ?',
    ][$column];
    return db_run($db, $sql, [term($db, 'registration')['semester_id'], $exceptCrn, $value])->fetchAll(PDO::FETCH_ASSOC);
}

/** Why this professor, time, room and size cannot be used. $crn is the class being edited. */
function scheduling_problems(PDO $db, mixed $facultyId, string $slot, string $room, mixed $seats, mixed $crn = 0): array
{
    $problems = [];
    $teaching = scheduled_classes($db, 'faculty_id', $facultyId, $crn);
    $limit = teaching_limit($db, $facultyId);
    if (count($teaching) >= $limit) {
        $problems[] = $limit ? "This professor's schedule is full (limit: $limit classes)." : 'Department chairs do not teach.';
    }
    if ($clash = clashing_class($db, $slot, $teaching)) {
        $problems[] = "The professor is teaching {$clash['course_name']} at that time.";
    }
    if ($clash = clashing_class($db, $slot, scheduled_classes($db, 'room_id', $room, $crn))) {
        $problems[] = "The room is used by {$clash['course_name']} at that time.";
    }

    $capacity = db_run($db, 'select num_seats from lecture where room_id = ? union select num_seats from lab where room_id = ?', [$room, $room])->fetchColumn();
    if (!$capacity || !ctype_digit((string) $seats) || $seats < 1 || $seats > $capacity) {
        $problems[] = $capacity ? "Seats must be between 1 and $capacity, the size of the room." : 'That room is not a classroom.';
    }
    $students = db_run($db, 'select student_id from student_history where crn = ?', [$crn])->fetchAll(PDO::FETCH_COLUMN);
    if ($seats < count($students)) {
        $problems[] = count($students) . ' students are already enrolled, so the class cannot be smaller than that.';
    }
    $busy = 0;
    foreach ($students as $studentId) {
        $others = db_run($db, 'select class_section.* from class_section
            inner join student_history on student_history.crn = class_section.crn
            where student_id = ? and class_section.semester_id = ? and class_section.crn <> ?',
            [$studentId, term($db, 'registration')['semester_id'], $crn])->fetchAll(PDO::FETCH_ASSOC);
        $busy += clashing_class($db, $slot, $others) ? 1 : 0;
    }
    if ($busy) {
        $problems[] = "$busy enrolled student(s) have another class at that time.";
    }
    return $problems;
}

function add_class(PDO $db, string $courseName, mixed $facultyId, string $slot, string $room, mixed $seats): array
{
    $db->beginTransaction();
    // One schedule change at a time, so a room or professor cannot be booked twice
    db_run($db, "select 1 from semester where term_status = 'registration' for update");
    $problems = scheduling_problems($db, $facultyId, $slot, $room, $seats);
    if (!$problems) {
        $term = term($db, 'registration')['semester_id'];
        $crn = $db->query('select coalesce(max(crn), 0) + 5 from class_section')->fetchColumn();
        db_run($db, 'insert into class_section (crn, course_name, section, faculty_id, building_id, room_id, semester_id, time_slot_id, available_seats)
            select ?, ?, (select coalesce(max(cast(section as unsigned)), 0) + 1 from class_section where semester_id = ? and course_name = ?),
            ?, building_id, room_id, ?, ?, ? from room where room_id = ?',
            [$crn, $courseName, $term, $courseName, $facultyId, $term, $slot, $seats, $room]);
        db_run($db, 'insert into faculty_history (faculty_id, crn, semester_id, course_id)
            select ?, ?, ?, course_id from course where course_name = ?', [$facultyId, $crn, $term, $courseName]);
    }
    $db->commit();
    return $problems;
}

function update_class(PDO $db, mixed $crn, mixed $facultyId, string $slot, string $room, mixed $seats): array
{
    $db->beginTransaction();
    db_run($db, "select 1 from semester where term_status = 'registration' for update");
    $term = db_run($db, 'select semester_id from class_section where crn = ? for update', [$crn])->fetchColumn();
    $problems = $term === term($db, 'registration')['semester_id']
        ? scheduling_problems($db, $facultyId, $slot, $room, $seats, $crn)
        : ['Only classes open for registration can be changed.'];
    if (!$problems) {
        db_run($db, 'update class_section inner join room on room.room_id = ?
            set class_section.room_id = room.room_id, class_section.building_id = room.building_id,
            faculty_id = ?, time_slot_id = ?, available_seats = ? where crn = ?', [$room, $facultyId, $slot, $seats, $crn]);
        db_run($db, 'update faculty_history set faculty_id = ? where crn = ?', [$facultyId, $crn]);
    }
    $db->commit();
    return $problems;
}

// ----------------------------------------------------- majors and minors

/** Undergraduate degrees take 120 credits, graduate programs fewer than 100. */
function major_level(array $major): string
{
    return $major['number_of_credits'] >= 100 ? 'Undergraduate' : 'Graduate';
}

function change_major(PDO $db, mixed $studentId, mixed $majorId): array
{
    $major = db_run($db, 'select * from major where major_id = ?', [$majorId])->fetch(PDO::FETCH_ASSOC);
    $type = db_run($db, 'select student_type from student where student_id = ?', [$studentId])->fetchColumn();
    if (!$major || !$type || major_level($major) !== $type) {
        return ['That major is not open to this student.'];
    }
    db_run($db, 'insert into student_major (major_id, student_id, date_added) values (?, ?, ?)
        on duplicate key update major_id = values(major_id), date_added = values(date_added)', [$majorId, $studentId, date('n/j/Y')]);
    // The student moves to the new major's department
    db_run($db, 'update undergraduate_student set department_id = ? where student_id = ?', [$major['department_id'], $studentId]);
    db_run($db, 'update graduate_student set department_id = ? where student_id = ?', [$major['department_id'], $studentId]);
    return [];
}

function change_minor(PDO $db, mixed $studentId, mixed $minorId): array
{
    if (!db_run($db, 'select 1 from minor, undergraduate_student where minor_id = ? and student_id = ?', [$minorId, $studentId])->fetchColumn()) {
        return ['That minor is not open to this student.'];
    }
    db_run($db, 'insert into student_minor (minor_id, student_id, date_added) values (?, ?, ?)
        on duplicate key update minor_id = values(minor_id), date_added = values(date_added)', [$minorId, $studentId, date('n/j/Y')]);
    return [];
}

// ----------------------------------------------------------- new accounts

/** Creates the user, the login and the record that belongs to the user type. */
function create_user(PDO $db, array $input): array
{
    $type = $input['user_type'] ?? '';
    // Each user type has its own ID range
    $base = ['Admin' => 1000000, 'Faculty' => 2000000, 'Researcher' => 3000000, 'Student' => 5000000][$type] ?? null;
    if ($base === null || ($input['password'] ?? '') === '') {
        return ['Choose a user type and enter a password.'];
    }
    $status = $input['status'] ?? '';
    if (in_array($type, ['Student', 'Faculty'], true) && !in_array($status, ['Full-Time', 'Part-Time'], true)) {
        return ['Choose full-time or part-time.'];
    }
    $major = $type === 'Student' ? db_run($db, 'select * from major where major_id = ?', [$input['major_id'] ?? 0])->fetch(PDO::FETCH_ASSOC) : null;
    if ($major === false) {
        return ['Choose a major.'];
    }
    if ($type === 'Faculty' && !db_run($db, 'select 1 from department where department_id = ?', [$input['department_id'] ?? 0])->fetchColumn()) {
        return ['Choose a department.'];
    }

    $today = date('n/j/Y');
    $text = fn (string $field): string => trim($input[$field] ?? '');
    $db->beginTransaction();
    try {
        $id = db_run($db, 'select coalesce(max(user_id), ?) + 1 from user where user_id between ? and ? for update', [$base, $base, $base + 999999])->fetchColumn();
        db_run($db, 'insert into user (user_id, first_name, last_name, date_of_birth, address, city, state, zip, user_type) values (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $text('first_name'), $text('last_name'), $text('date_of_birth'), $text('address'), $text('city'), $text('state'), $text('zip'), $type]);
        db_run($db, 'insert into login (user_id, email, password, user_type) values (?, ?, ?, ?)',
            [$id, $text('email'), password_hash($input['password'], PASSWORD_DEFAULT), $type]);

        $partTime = $status === 'Part-Time';
        if ($type === 'Admin') {
            db_run($db, "insert into administrator (admin_id, privilege_status) values (?, 'Full Access')", [$id]);
        } elseif ($type === 'Researcher') {
            db_run($db, "insert into institutional_researcher (researcher_id, privilege_status) values (?, 'Full Access')", [$id]);
        } elseif ($type === 'Faculty') {
            db_run($db, "insert into faculty (faculty_id, f_rank, faculty_type) values (?, 'Professor', ?)", [$id, $status]);
            db_run($db, 'insert into department_faculty (department_id, faculty_id, date_of_appointment, percent_time) values (?, ?, ?, ?)',
                [$input['department_id'], $id, $today, $partTime ? '50%' : '100%']);
            db_run($db, $partTime ? 'insert into part_time_faculty (faculty_id, current_courses) values (?, 0)'
                : 'insert into full_time_faculty (faculty_id, current_courses) values (?, 0)', [$id]);
        } else {
            $level = major_level($major);
            db_run($db, 'insert into student (student_id, student_type) values (?, ?)', [$id, $level]);
            if ($level === 'Undergraduate') {
                db_run($db, "insert into undergraduate_student (student_id, student_year, department_id, student_type) values (?, 'Freshman', ?, ?)",
                    [$id, $major['department_id'], $status]);
                db_run($db, $partTime ? 'insert into part_time_undergraduate_student (student_id, current_credits) values (?, 0)'
                    : 'insert into full_time_undergraduate_student (student_id, current_credits) values (?, 0)', [$id]);
            } else {
                $program = str_contains($major['major_name'], 'Ph.D') ? 'Ph.D.' : 'Master';
                db_run($db, 'insert into graduate_student (student_id, student_type, department_id) values (?, ?, ?)', [$id, $status, $major['department_id']]);
                db_run($db, $partTime ? 'insert into part_time_graduate_student (student_id, current_credits, program, year) values (?, 0, ?, 1)'
                    : 'insert into full_time_graduate_student (student_id, current_credits, program, year) values (?, 0, ?, 1)', [$id, $program]);
            }
            db_run($db, 'insert into student_major (major_id, student_id, date_added) values (?, ?, ?)', [$major['major_id'], $id, $today]);
        }
        $db->commit();
        return [];
    } catch (PDOException $error) {
        $db->rollBack();
        // 23000 is a duplicate key, and the email is the only value the admin picks
        return [$error->getCode() === '23000' ? 'Email already taken, try again.' : 'Check the form: the state needs 2 letters and the zip 5 digits.'];
    }
}

// ---------------------------------------------------------------- deletes

/**
 * Refuses when students took these classes, because deleting a class, course
 * or professor also deletes the grades. Classes that are only open for
 * registration can go; their students are taken off them.
 */
function student_record_problems(PDO $db, string $column, mixed $value): array
{
    if (!in_array($column, ['class_section.crn', 'class_section.faculty_id', 'student_history.course_id'], true)) {
        throw new InvalidArgumentException($column);
    }
    $students = db_run($db, "select count(distinct student_history.student_id) from student_history
        inner join class_section on class_section.crn = student_history.crn
        inner join semester on semester.semester_id = student_history.semester_id
        where $column = ? and (term_status is null or term_status <> 'registration' or grade is not null)", [$value])->fetchColumn();
    return $students ? ["Not deleted: this would also erase the grades of $students student" . ($students > 1 ? 's' : '') . '.'] : [];
}

function delete_class(PDO $db, mixed $crn): array
{
    return student_record_problems($db, 'class_section.crn', $crn)
        ?: attempt($db, fn () => db_run($db, 'delete from class_section where crn = ?', [$crn]));
}

function delete_course(PDO $db, mixed $courseId): array
{
    return student_record_problems($db, 'student_history.course_id', $courseId)
        ?: attempt($db, fn () => db_run($db, 'delete from course where course_id = ?', [$courseId]));
}

/** A student's own records go with the student. */
function delete_user(PDO $db, mixed $userId): array
{
    return student_record_problems($db, 'class_section.faculty_id', $userId)
        ?: attempt($db, fn () => db_run($db, 'delete from user where user_id = ?', [$userId]));
}

/** Runs a change completely or not at all. Returns the message if it failed. */
function attempt(PDO $db, callable $change, string $message = 'Something went wrong.'): array
{
    try {
        $db->beginTransaction();
        $change();
        $db->commit();
        return [];
    } catch (PDOException $error) {
        $db->rollBack();
        error_log($error->getMessage());
        return [$message];
    }
}
