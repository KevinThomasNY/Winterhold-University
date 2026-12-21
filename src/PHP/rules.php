<?php
// The university's rules, in one place: semesters, grades, registration,
// class scheduling, majors, new accounts and deletes. Loaded by auth.php.
//
// Functions that can refuse a request return a list of reasons. An empty list
// means it worked.

// -------------------------------------------------------------- semesters

/** The semester that is Term::CURRENT or Term::REGISTRATION. */
function term(PDO $db, string $status): array
{
    static $terms = [];
    return $terms[$status] ??= db_row($db, 'select * from semester where term_status = ?', [$status])
        ?? throw new RuntimeException("No semester is marked '$status'.");
}

/** Turns "Fall22" into "Fall 2022". */
function term_label(array $semester): string
{
    return rtrim($semester['semester_name'], '0123456789') . ' ' . $semester['semester_year'];
}

/** Turns "Fall22" into "Fall 22". */
function term_short_label(array $semester): string
{
    return preg_replace('/\d+$/', ' $0', $semester['semester_name']);
}

function current_semester_id(PDO $db): string
{
    return term($db, Term::CURRENT)['semester_id'];
}

function registration_semester_id(PDO $db): string
{
    return term($db, Term::REGISTRATION)['semester_id'];
}

function today(): string
{
    return date(DISPLAY_DATE);
}

/** Grades that professors still have to enter for the current semester. */
function missing_grades(PDO $db): int
{
    return db_value($db, 'select count(*) from student_history where grade is null and semester_id = ?', [current_semester_id($db)]);
}

/**
 * Ends the current semester. The registration semester becomes the current one,
 * and a new one opens with the classes of the same season a year earlier.
 * Students who completed their degree graduate.
 */
function start_next_semester(PDO $db): array
{
    [$ending, $starting] = [term($db, Term::CURRENT), term($db, Term::REGISTRATION)];
    if ($missing = missing_grades($db)) {
        return ["$missing grades are still missing for " . term_label($ending) . '.'];
    }
    $plan = semester_plan(next_semester_id($starting['semester_id']));

    return attempt($db, function () use ($db, $ending, $starting, $plan): void {
        $mark = fn (?string $status, string $id, ?string $from) => db_run(
            $db, 'update semester set term_status = ? where semester_id = ? and term_status = ?', [$status, $id, $from]
        )->rowCount();
        // Fails when somebody else has just done the same
        if (!$mark(Term::PAST, $ending['semester_id'], Term::CURRENT)) {
            throw new PDOException('The semester has already changed.');
        }
        $mark(Term::CURRENT, $starting['semester_id'], Term::REGISTRATION);
        db_insert($db, 'semester', $plan['row'] + ['term_status' => Term::REGISTRATION]);
        foreach ($plan['events'] as $event) {
            db_insert($db, 'calendar_event', $event);
        }
        copy_classes($db, semester_year_before($plan['row']['semester_id']), $plan['row']['semester_id']);

        foreach (db_column($db, 'select student_id from student where student_status = ?', [StudentStatus::ACTIVE]) as $studentId) {
            $record = academic_record($db, $studentId);
            if (degree_complete($db, $studentId, $record)) {
                graduate($db, $studentId, $ending['semester_end_time'], $starting['semester_id']);
            }
            db_run($db, 'update undergraduate_student set student_year = ? where student_id = ?', [year_name($record['credits']), $studentId]);
        }
    }, 'The semester could not be changed. Reload the page and try again.');
}

/** Opens the same classes again in another semester. */
function copy_classes(PDO $db, string $from, string $to): void
{
    db_run($db, 'insert into class_section (crn, course_name, section, faculty_id, building_id, room_id, semester_id, time_slot_id, available_seats)
        select ? + ? * row_number() over (order by crn), course_name, section, faculty_id, building_id, room_id, ?, time_slot_id, available_seats
        from class_section where semester_id = ?', [last_crn($db), CRN_STEP, $to, $from]);
    db_run($db, 'insert into faculty_history (faculty_id, crn, semester_id, course_id)
        select faculty_id, crn, semester_id, course_id from class_section
        inner join course on course.course_name = class_section.course_name where semester_id = ?', [$to]);
}

function last_crn(PDO $db): int
{
    return db_value($db, 'select coalesce(max(crn), 0) from class_section');
}

/** Ends everything that is only for current students. */
function graduate(PDO $db, int $studentId, string $date, string $registeredFor): void
{
    db_run($db, 'update student set student_status = ?, status_date = ? where student_id = ?', [StudentStatus::GRADUATED, $date, $studentId]);
    db_run($db, 'delete from student_history where student_id = ? and semester_id = ?', [$studentId, $registeredFor]);
    db_run($db, 'delete from advisor where student_id = ?', [$studentId]);
    db_run($db, 'delete from student_hold where student_id = ?', [$studentId]);
}

// ----------------------------------------------------------------- grades

/** Freshman, Sophomore, Junior or Senior. */
function year_name(int $credits): string
{
    return YEAR_NAMES[min(count(YEAR_NAMES) - 1, intdiv($credits, CREDITS_PER_YEAR))];
}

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
    $rows = db_all($db, 'select student_history.course_id, grade, course_credits from student_history
        inner join semester on semester.semester_id = student_history.semester_id
        inner join course on course.course_id = student_history.course_id
        where term_status is null and grade <> ? and student_id = ?', [WITHDRAWN, $studentId]);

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
        $earned += $grade === FAILING_GRADE ? 0 : $credits[$id];
    }
    $attempted = array_sum($credits);
    return ['gpa' => $attempted ? $points / $attempted : 0.0, 'credits' => $earned, 'grades' => $best];
}

/** True when every major and minor requirement is met and there are enough credits. */
function degree_complete(PDO $db, mixed $studentId, array $record): bool
{
    $needed = db_value($db, 'select number_of_credits from major inner join student_major using (major_id) where student_id = ?', [$studentId]);
    if (!$needed || $record['credits'] < $needed) {
        return false;
    }
    $requirements = db_all($db, 'select course_id, min_grade from major_requirements inner join student_major using (major_id) where student_id = ?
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
    $slots ??= array_column(time_slots($db), null, 'time_slot_id');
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
    $enrolled ??= db_run($db, 'select crn, count(*) from student_history group by crn')->fetchAll(PDO::FETCH_KEY_PAIR);
    return max(0, $capacity - ($enrolled[$crn] ?? 0));
}

// ----------------------------------------------------------- registration

function register_student(PDO $db, mixed $studentId, mixed $crn): array
{
    $db->beginTransaction();
    // Lock the student and the class, so two requests cannot take the last seat
    $student = db_row($db, 'select * from student where student_id = ? for update', [$studentId]);
    $class = db_row($db, 'select class_section.*, course_id from class_section
        inner join course on course.course_name = class_section.course_name where crn = ? for update of class_section', [$crn]);
    $problems = $student && $class ? registration_problems($db, $student, $class) : ['Student or class not found.'];
    if (!$problems) {
        db_insert($db, 'student_history', [
            'student_id' => $studentId, 'crn' => $crn, 'semester_id' => $class['semester_id'], 'course_id' => $class['course_id'],
        ]);
    }
    $db->commit();
    return $problems;
}

/** Why this student cannot take this class. Both are rows of their tables, the class with its course_id. */
function registration_problems(PDO $db, array $student, array $class): array
{
    $registration = term($db, Term::REGISTRATION);
    if ($class['semester_id'] !== $registration['semester_id']) {
        return ['Registration is only open for ' . term_label($registration) . '.'];
    }
    ['student_id' => $studentId, 'student_type' => $level] = $student;
    $courseId = $class['course_id'];
    $problems = [];

    if ($student['student_status'] !== StudentStatus::ACTIVE) {
        $problems[] = 'Only current students can register.';
    }
    if (db_exists($db, 'select 1 from student_hold where student_id = ?', [$studentId])) {
        $problems[] = 'Student has a hold, cannot register for a class.';
    }
    if (course_level($courseId) !== $level) {
        $problems[] = $level === Level::UNDERGRADUATE
            ? 'Cannot take a graduate course as an undergraduate student.'
            : 'Cannot take an undergraduate course as a graduate student.';
    }
    if (seats_left($db, $class['crn'], $class['available_seats']) === 0) {
        $problems[] = 'This class is full.';
    }

    $history = db_all($db, 'select student_history.*, term_status, class_section.course_name, time_slot_id from student_history
        inner join semester on semester.semester_id = student_history.semester_id
        inner join class_section on class_section.crn = student_history.crn
        where student_id = ?', [$studentId]);
    $schedule = array_filter($history, fn ($row) => $row['term_status'] === Term::REGISTRATION);
    $earlier = array_filter($history, fn ($row) => $row['term_status'] !== Term::REGISTRATION);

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
            $inProgress = $row['grade'] === null && $row['term_status'] === Term::CURRENT;
            if ($row['course_id'] === $id && ($inProgress || meets_grade($row['grade'], $minimum))) {
                return true;
            }
        }
        return false;
    };
    if ($has($courseId, PASSING_GRADE)) {
        $problems[] = 'Course already passed or in progress. It can only be retaken after a grade below ' . PASSING_GRADE . '.';
    }
    foreach (prerequisites($db, $courseId) as $prereq) {
        $minimum = $prereq['minimum_grade'] ?? PASSING_GRADE;
        if (!$has($prereq['course_id'], $minimum)) {
            $problems[] = "Prerequisite not met: {$prereq['course_id']} with a $minimum or better.";
        }
    }
    return $problems;
}

/** Only a class from the open registration term can be dropped, never past grades. */
function drop_student(PDO $db, mixed $studentId, mixed $crn): array
{
    $registration = term($db, Term::REGISTRATION);
    $dropped = db_run($db, 'delete from student_history where student_id = ? and crn = ? and semester_id = ?',
        [$studentId, $crn, $registration['semester_id']])->rowCount();
    return $dropped ? [] : ['This class is not on the ' . term_label($registration) . ' schedule.'];
}

// ------------------------------------------------------------- scheduling

/** Classes a professor may teach per semester. Chairs do not teach. */
function teaching_limit(PDO $db, mixed $facultyId): int
{
    $professor = db_row($db, 'select f_rank, faculty_type from faculty where faculty_id = ?', [$facultyId]);
    return !$professor || $professor['f_rank'] === Rank::CHAIR ? 0 : TEACHING_LIMITS[$professor['faculty_type']];
}

/** Classes in the registration term, for one professor or one room. */
function scheduled_classes(PDO $db, string $column, mixed $value, mixed $exceptCrn = 0): array
{
    $sql = [
        'faculty_id' => 'select * from class_section where semester_id = ? and crn <> ? and faculty_id = ?',
        'room_id' => 'select * from class_section where semester_id = ? and crn <> ? and room_id = ?',
    ][$column];
    return db_all($db, $sql, [registration_semester_id($db), $exceptCrn, $value]);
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

    $capacity = db_value($db, 'select num_seats from lecture where room_id = ? union select num_seats from lab where room_id = ?', [$room, $room]);
    if (!$capacity || !ctype_digit((string) $seats) || $seats < 1 || $seats > $capacity) {
        $problems[] = $capacity ? "Seats must be between 1 and $capacity, the size of the room." : 'That room is not a classroom.';
    }
    $students = db_column($db, 'select student_id from student_history where crn = ?', [$crn]);
    if ($seats < count($students)) {
        $problems[] = count($students) . ' students are already enrolled, so the class cannot be smaller than that.';
    }
    $busy = 0;
    foreach ($students as $studentId) {
        $others = db_all($db, 'select class_section.* from class_section
            inner join student_history on student_history.crn = class_section.crn
            where student_id = ? and class_section.semester_id = ? and class_section.crn <> ?',
            [$studentId, registration_semester_id($db), $crn]);
        $busy += clashing_class($db, $slot, $others) ? 1 : 0;
    }
    if ($busy) {
        $problems[] = "$busy enrolled student(s) have another class at that time.";
    }
    return $problems;
}

/** One schedule change at a time, so a room or professor cannot be booked twice. */
function lock_schedule(PDO $db): void
{
    db_run($db, 'select 1 from semester where term_status = ? for update', [Term::REGISTRATION]);
}

function add_class(PDO $db, string $courseName, mixed $facultyId, string $slot, string $room, mixed $seats): array
{
    $db->beginTransaction();
    lock_schedule($db);
    $problems = scheduling_problems($db, $facultyId, $slot, $room, $seats);
    if (!$problems) {
        $semesterId = registration_semester_id($db);
        $crn = last_crn($db) + CRN_STEP;
        db_insert($db, 'class_section', [
            'crn' => $crn,
            'course_name' => $courseName,
            'section' => db_value($db, 'select coalesce(max(cast(section as unsigned)), 0) + 1 from class_section
                where semester_id = ? and course_name = ?', [$semesterId, $courseName]),
            'faculty_id' => $facultyId,
            'building_id' => db_value($db, 'select building_id from room where room_id = ?', [$room]),
            'room_id' => $room,
            'semester_id' => $semesterId,
            'time_slot_id' => $slot,
            'available_seats' => $seats,
        ]);
        db_insert($db, 'faculty_history', [
            'faculty_id' => $facultyId,
            'crn' => $crn,
            'semester_id' => $semesterId,
            'course_id' => db_value($db, 'select course_id from course where course_name = ?', [$courseName]),
        ]);
    }
    $db->commit();
    return $problems;
}

function update_class(PDO $db, mixed $crn, mixed $facultyId, string $slot, string $room, mixed $seats): array
{
    $db->beginTransaction();
    lock_schedule($db);
    $semesterId = db_value($db, 'select semester_id from class_section where crn = ? for update', [$crn]);
    $problems = $semesterId === registration_semester_id($db)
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

/**
 * Adds the days and the hours that do not exist yet, in every combination with
 * the ones that do. Returns what happened, or null when it failed.
 */
function add_time_slots(PDO $db, array $days, string $start, string $end): ?array
{
    $days = implode(array_intersect(array_keys(DAY_NAMES), $days));
    [$start, $end] = [date(CLOCK_TIME, strtotime($start)), date(CLOCK_TIME, strtotime($end))];
    // Periods are numbered, and the number is part of every ID that belongs to one
    $combine = function (string $days, int $period) use ($db): void {
        db_insert($db, 'ts_day', ['time_slot_day' => "TSD$days$period", 'day_id' => $days]);
        db_insert($db, 'time_slot', ['time_slot_id' => "TS{$days}P$period", 'day_id' => "TSD$days$period", 'period_id' => "TSP$period"]);
    };
    $messages = [];
    $problems = attempt($db, function () use ($db, $days, $start, $end, $combine, &$messages): void {
        $periods = db_value($db, 'select count(*) from period');
        if (db_exists($db, 'select 1 from period where period_start = ? and period_end = ?', [$start, $end])) {
            $messages[] = 'The Selected Start Time And End Time Exist Already';
        } else {
            $periods++;
            db_insert($db, 'period', ['period_id' => "TSP$periods", 'period_start' => $start, 'period_end' => $end]);
            foreach (db_column($db, 'select day_id from day') as $existing) {
                $combine($existing, $periods);
            }
            $messages[] = 'New start & end time added';
        }
        if (db_exists($db, 'select 1 from day where day_id = ?', [$days])) {
            $messages[] = 'The Selected day(s) already exists';
        } else {
            db_insert($db, 'day', ['day_id' => $days]);
            foreach (range(1, $periods) as $period) {
                $combine($days, $period);
            }
            $messages[] = 'New day(s) added';
        }
    });
    return $problems ? null : $messages;
}

// --------------------------------------------------------------- courses

function add_course(PDO $db, string $courseId, string $department, array $input): array
{
    $name = $input['courseName'] ?? '';
    $problems = array_keys(array_filter([
        'Course name already used' => db_exists($db, 'select 1 from course where course_name = ?', [$name]),
        'Course number already used' => db_exists($db, 'select 1 from course where course_id = ?', [$courseId]),
    ]));
    return $problems ?: attempt($db, fn () => db_insert($db, 'course', [
        'course_id' => $courseId,
        'course_name' => $name,
        'course_credits' => $input['courseCredits'] ?? null,
        // "Mathematics" and "Computer & Information Science" share one department
        'department_id' => db_value($db, "select department_id from department where department_name like concat('%', ?, '%')", [$department]) ?: null,
        'course_description' => trim($input['courseDescription'] ?? '') ?: null,
    ]), 'Course Not Added');
}

// ----------------------------------------------------- majors and minors

/** Undergraduate degrees take 120 credits, graduate programs far fewer. */
function major_level(array $major): string
{
    return $major['number_of_credits'] >= MIN_UNDERGRADUATE_CREDITS ? Level::UNDERGRADUATE : Level::GRADUATE;
}

function course_number(string $courseId): int
{
    return (int) substr($courseId, -COURSE_NUMBER_DIGITS);
}

function course_level(string $courseId): string
{
    return course_number($courseId) >= FIRST_GRADUATE_COURSE ? Level::GRADUATE : Level::UNDERGRADUATE;
}

function find_major(PDO $db, mixed $majorId): ?array
{
    return db_row($db, 'select * from major where major_id = ?', [$majorId]);
}

function change_major(PDO $db, mixed $studentId, mixed $majorId): array
{
    $major = find_major($db, $majorId);
    $level = db_value($db, 'select student_type from student where student_id = ?', [$studentId]);
    if (!$major || !$level || major_level($major) !== $level) {
        return ['That major is not open to this student.'];
    }
    db_run($db, 'insert into student_major (major_id, student_id, date_added) values (?, ?, ?)
        on duplicate key update major_id = values(major_id), date_added = values(date_added)', [$majorId, $studentId, today()]);
    // The student moves to the new major's department
    db_run($db, 'update undergraduate_student set department_id = ? where student_id = ?', [$major['department_id'], $studentId]);
    db_run($db, 'update graduate_student set department_id = ? where student_id = ?', [$major['department_id'], $studentId]);
    return [];
}

function change_minor(PDO $db, mixed $studentId, mixed $minorId): array
{
    if (!db_exists($db, 'select 1 from minor, undergraduate_student where minor_id = ? and student_id = ?', [$minorId, $studentId])) {
        return ['That minor is not open to this student.'];
    }
    db_run($db, 'insert into student_minor (minor_id, student_id, date_added) values (?, ?, ?)
        on duplicate key update minor_id = values(minor_id), date_added = values(date_added)', [$minorId, $studentId, today()]);
    return [];
}

// -------------------------------------------------------------- accounts

/** The columns of USER_FIELDS, from a form. */
function user_details(array $input): array
{
    $names = array_keys(array_merge(...USER_FIELDS));
    return array_combine($names, array_map(fn ($name) => isset($input[$name]) ? trim($input[$name]) : null, $names));
}

/** Creates the user, the login and the records that belong to the user type. */
function create_user(PDO $db, array $input): array
{
    $type = $input['user_type'] ?? '';
    $base = USER_ID_BASE[$type] ?? null;
    if ($base === null || ($input['password'] ?? '') === '') {
        return ['Choose a user type and enter a password.'];
    }
    $load = $input['status'] ?? '';
    if (in_array($type, [Role::STUDENT, Role::FACULTY], true) && !in_array($load, Load::ALL, true)) {
        return ['Choose full-time or part-time.'];
    }
    $major = $type === Role::STUDENT ? find_major($db, $input['major_id'] ?? 0) : null;
    if ($type === Role::STUDENT && !$major) {
        return ['Choose a major.'];
    }
    $departmentId = $input['department_id'] ?? 0;
    if ($type === Role::FACULTY && !db_exists($db, 'select 1 from department where department_id = ?', [$departmentId])) {
        return ['Choose a department.'];
    }

    $db->beginTransaction();
    try {
        $id = db_value($db, 'select coalesce(max(user_id), ?) + 1 from user where user_id between ? and ? for update',
            [$base, $base, $base + USER_ID_RANGE - 1]);
        db_insert($db, 'user', ['user_id' => $id, ...user_details($input), 'user_type' => $type]);
        db_insert($db, 'login', [
            'user_id' => $id, 'email' => trim($input['email'] ?? ''), 'password' => password_hash($input['password'], PASSWORD_DEFAULT), 'user_type' => $type,
        ]);
        match ($type) {
            Role::ADMIN => db_insert($db, 'administrator', ['admin_id' => $id, 'privilege_status' => FULL_ACCESS]),
            Role::RESEARCHER => db_insert($db, 'institutional_researcher', ['researcher_id' => $id, 'privilege_status' => FULL_ACCESS]),
            Role::FACULTY => add_professor_record($db, $id, $load, $departmentId),
            Role::STUDENT => add_student_record($db, $id, $load, $major),
        };
        $db->commit();
        return [];
    } catch (PDOException $error) {
        $db->rollBack();
        // The email is the only unique value the admin picks
        return [$error->getCode() === DUPLICATE_KEY ? 'Email already taken, try again.' : 'Check the form: the state needs 2 letters and the zip 5 digits.'];
    }
}

function add_professor_record(PDO $db, int $id, string $load, mixed $departmentId): void
{
    db_insert($db, 'faculty', ['faculty_id' => $id, 'f_rank' => Rank::PROFESSOR, 'faculty_type' => $load]);
    db_insert($db, 'department_faculty', [
        'department_id' => $departmentId, 'faculty_id' => $id, 'date_of_appointment' => today(), 'percent_time' => PERCENT_TIME[$load],
    ]);
    db_insert($db, Load::TABLE_PREFIX[$load] . '_faculty', ['faculty_id' => $id, 'current_courses' => 0]);
}

function add_student_record(PDO $db, int $id, string $load, array $major): void
{
    $level = major_level($major);
    $record = ['student_id' => $id, 'student_type' => $load, 'department_id' => $major['department_id']];
    $credits = ['student_id' => $id, 'current_credits' => 0];
    db_insert($db, 'student', ['student_id' => $id, 'student_type' => $level]);
    if ($level === Level::UNDERGRADUATE) {
        db_insert($db, 'undergraduate_student', $record + ['student_year' => year_name(0)]);
        db_insert($db, Load::TABLE_PREFIX[$load] . '_undergraduate_student', $credits);
    } else {
        $program = str_contains($major['major_name'], DOCTORATE) ? DOCTORATE : MASTER;
        db_insert($db, 'graduate_student', $record);
        db_insert($db, Load::TABLE_PREFIX[$load] . '_graduate_student', $credits + ['program' => $program, 'year' => 1]);
    }
    db_insert($db, 'student_major', ['major_id' => $major['major_id'], 'student_id' => $id, 'date_added' => today()]);
}

/** Saves the edit form of a user. A blank password means keep the current one. */
function update_user(PDO $db, mixed $userId, array $input): array
{
    return attempt($db, function () use ($db, $userId, $input): void {
        $details = user_details($input);
        $columns = implode(', ', array_map(fn ($name) => "$name = ?", array_keys($details)));
        db_run($db, "update user set $columns where user_id = ?", [...array_values($details), $userId]);
        $password = $input['password'] ?? '';
        if ($password !== '') {
            // A new password settles any reset request (matched on the old email, before it changes)
            db_run($db, 'delete from forgot_pw where email_reset = (select email from login where user_id = ?)', [$userId]);
            db_run($db, 'update login set password = ? where user_id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
        }
        db_run($db, 'update login set email = ? where user_id = ?', [$input['email'] ?? null, $userId]);
    }, 'Invalid form inputs');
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
    $students = db_value($db, "select count(distinct student_history.student_id) from student_history
        inner join class_section on class_section.crn = student_history.crn
        inner join semester on semester.semester_id = student_history.semester_id
        where $column = ? and (not term_status <=> ? or grade is not null)", [$value, Term::REGISTRATION]);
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
