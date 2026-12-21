<?php
// Works out the dates of any semester. Used by the seed script and when an
// admin starts the next semester. Fall 2026 and Spring 2027 match the dates
// SUNY Old Westbury published; other years follow the same pattern.

/** SEMF2026 -> SEMS2027 -> SEMF2027 */
function next_semester_id(string $id): string
{
    $year = (int) substr($id, 4);
    return $id[3] === 'F' ? 'SEMS' . ($year + 1) : 'SEMF' . $year;
}

/** The semester row (without term_status) and its calendar events. */
function semester_plan(string $id): array
{
    $fall = $id[3] === 'F';
    $year = (int) substr($id, 4);
    $start = semester_start($id);
    $day = fn (int $days): DateTimeImmutable => $start->modify("+$days days");
    $on = fn (string $date): DateTimeImmutable => new DateTimeImmutable($date);

    if ($fall) {
        $opens = semester_start('SEMS' . $year)->modify('+78 days');
        [$nextOpens, $finals, $end] = [57, 108, 114];
        $labor = $on("first monday of september $year");
        $thanks = $on("fourth thursday of november $year");
        $events = [
            [$labor, null, 'Labor Day: no classes'],
            [$thanks->modify('-1 day'), $thanks->modify('+2 days'), 'Thanksgiving break'],
        ];
        $withdraw = 101;
    } else {
        $opens = semester_start('SEMF' . ($year - 1))->modify('+57 days');
        [$nextOpens, $finals, $end] = [78, 107, 113];
        $events = [
            [$on("third monday of february $year"), null, "Presidents' Day: no classes"],
            [$day(47), $day(54), 'Spring break'],
            [$day($end + 1), null, 'Commencement'],
        ];
        $withdraw = 59;
    }
    $gradesDue = $day($end + 7);
    $next = $fall ? 'Spring ' . ($year + 1) : "Fall $year";
    $events = [
        [$day(-1), null, 'Residence halls open'],
        [$start, null, 'First day of classes'],
        [$day(6), null, 'Last day to add or drop a class'],
        [$day($nextOpens), null, "Registration opens for $next"],
        [$day($withdraw), null, 'Last day to withdraw from a class'],
        [$day($finals - 1), null, 'Last day of classes'],
        [$day($finals), $day($end), 'Final exams'],
        [$gradesDue, null, 'Grades due'],
        ...$events,
    ];
    usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

    return [
        'row' => [
            $id, ($fall ? 'Fall' : 'Spring') . substr((string) $year, 2), $year,
            $start->format('n/j/Y'), $day($end)->format('n/j/Y'), $opens->format('n/j/Y'),
            $day(6)->format('n/j/Y'), $gradesDue->format('n/j/Y'),
        ],
        'events' => array_map(fn ($event) => [$id, $event[0]->format('Y-m-d'), $event[1]?->format('Y-m-d'), $event[2]], $events),
    ];
}

/** Classes start on the Monday between the 22nd and the 28th. */
function semester_start(string $id): DateTimeImmutable
{
    $year = substr($id, 4);
    return new DateTimeImmutable(($id[3] === 'F' ? "$year-08-21" : "$year-01-21") . ' next monday');
}
