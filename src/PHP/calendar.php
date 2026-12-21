<?php
// Semester IDs and dates. Used by the app and by the seed script. Fall 2026 and
// Spring 2027 match the dates SUNY Old Westbury published; other years follow
// the same pattern.
//
// An ID is SEM, F or S for the season, and the year: SEMF2026 is Fall 2026.

const SEMESTER_LETTERS = [Season::FALL => 'F', Season::SPRING => 'S'];
const SEMESTER_ID = '/^SEM([FS])(\d{4})$/';

// Days after the first day of classes
const ADD_DROP_ENDS = 6;
const SEMESTER_DAYS = [
    Season::FALL => ['next registration' => 57, 'withdraw' => 101, 'finals' => 108, 'end' => 114],
    Season::SPRING => ['next registration' => 78, 'withdraw' => 59, 'finals' => 107, 'end' => 113],
];
const SPRING_BREAK_DAYS = [47, 54];
const GRADING_DAYS = 7;     // after the last day of finals

function semester_id(string $season, int $year): string
{
    return 'SEM' . SEMESTER_LETTERS[$season] . $year;
}

/** SEMF2026 -> ['Fall', 2026] */
function semester_parts(string $id): array
{
    if (!preg_match(SEMESTER_ID, $id, $parts)) {
        throw new InvalidArgumentException("$id is not a semester.");
    }
    return [array_search($parts[1], SEMESTER_LETTERS, true), (int) $parts[2]];
}

/** SEMF2026 -> SEMS2027 -> SEMF2027 */
function next_semester_id(string $id): string
{
    [$season, $year] = semester_parts($id);
    return $season === Season::FALL ? semester_id(Season::SPRING, $year + 1) : semester_id(Season::FALL, $year);
}

/** SEMF2026 -> SEMS2026 -> SEMF2025 */
function previous_semester_id(string $id): string
{
    [$season, $year] = semester_parts($id);
    return $season === Season::FALL ? semester_id(Season::SPRING, $year) : semester_id(Season::FALL, $year - 1);
}

/** SEMF2026 -> SEMF2025 */
function semester_year_before(string $id): string
{
    [$season, $year] = semester_parts($id);
    return semester_id($season, $year - 1);
}

/** Classes start on the Monday between the 22nd and the 28th of August or January. */
function semester_start(string $id): DateTimeImmutable
{
    [$season, $year] = semester_parts($id);
    return new DateTimeImmutable(($season === Season::FALL ? "$year-08-21" : "$year-01-21") . ' next monday');
}

/** The semester row (without term_status) and its calendar_event rows, both by column. */
function semester_plan(string $id): array
{
    [$season, $year] = semester_parts($id);
    $days = SEMESTER_DAYS[$season];
    $start = semester_start($id);
    $day = fn (int $after): DateTimeImmutable => $start->modify("$after days");
    $on = fn (string $date): DateTimeImmutable => new DateTimeImmutable("$date $year");

    if ($season === Season::FALL) {
        $thanksgiving = $on('fourth thursday of november');
        $holidays = [
            [$on('first monday of september'), null, 'Labor Day: no classes'],
            [$thanksgiving->modify('-1 day'), $thanksgiving->modify('+2 days'), 'Thanksgiving break'],
        ];
    } else {
        $holidays = [
            [$on('third monday of february'), null, "Presidents' Day: no classes"],
            [...array_map($day, SPRING_BREAK_DAYS), 'Spring break'],
            [$day($days['end'] + 1), null, 'Commencement'],
        ];
    }

    $previous = previous_semester_id($id);
    $registration = semester_start($previous)->modify(SEMESTER_DAYS[semester_parts($previous)[0]]['next registration'] . ' days');
    $gradesDue = $day($days['end'] + GRADING_DAYS);
    $events = [
        [$day(-1), null, 'Residence halls open'],
        [$start, null, 'First day of classes'],
        [$day(ADD_DROP_ENDS), null, 'Last day to add or drop a class'],
        [$day($days['next registration']), null, 'Registration opens for ' . implode(' ', semester_parts(next_semester_id($id)))],
        [$day($days['withdraw']), null, 'Last day to withdraw from a class'],
        [$day($days['finals'] - 1), null, 'Last day of classes'],
        [$day($days['finals']), $day($days['end']), 'Final exams'],
        [$gradesDue, null, 'Grades due'],
        ...$holidays,
    ];
    usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

    return [
        'row' => [
            'semester_id' => $id,
            'semester_name' => $season . substr((string) $year, 2),
            'semester_year' => $year,
            'semester_start_time' => $start->format(DISPLAY_DATE),
            'semester_end_time' => $day($days['end'])->format(DISPLAY_DATE),
            'registration_date' => $registration->format(DISPLAY_DATE),
            'drop_course' => $day(ADD_DROP_ENDS)->format(DISPLAY_DATE),
            'grade_due' => $gradesDue->format(DISPLAY_DATE),
        ],
        'events' => array_map(fn ($event) => [
            'semester_id' => $id,
            'starts_on' => $event[0]->format(DATABASE_DATE),
            'ends_on' => $event[1]?->format(DATABASE_DATE),
            'event_name' => $event[2],
        ], $events),
    ];
}
