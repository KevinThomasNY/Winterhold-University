<?php
// Statistics about the university. Only current students are counted.
$active = [StudentStatus::ACTIVE];
$users = db_all($db, 'select user_type as name, count(*) as total from user
    left join student on student.student_id = user.user_id
    where user_type <> ? and (student_status is null or student_status = ?)
    group by user_type', [Role::RESEARCHER, ...$active]);
$students = db_all($db, 'select student_type as name, count(*) as total from student
    where student_status = ? group by student_type', $active);
$majors = db_all($db, 'select major_name as name, count(*) as total from major
    inner join student_major on major.major_id = student_major.major_id
    inner join student on student.student_id = student_major.student_id
    where student_status = ? group by major_name', $active);
$minors = db_all($db, 'select minor_name as name, count(*) as total from minor
    inner join student_minor on minor.minor_id = student_minor.minor_id
    inner join student on student.student_id = student_minor.student_id
    where student_status = ? group by minor_name', $active);
$faculty = db_all($db, 'select department_name as name, count(*) as total from department
    inner join department_faculty on department.department_id = department_faculty.department_id
    group by department_name');

// Students and graduates per school year. A school year starts in the fall.
$history = db_all($db, 'select semester_year, count(distinct student_id) as students
    from student_history inner join semester using (semester_id)
    where semester_name like ? and not term_status <=> ?
    group by semester_year order by semester_year', [Season::FALL . '%', Term::REGISTRATION]);
$graduates = db_run($db, 'select right(status_date, 4), count(*) from student where student_status = ?
    group by 1', [StudentStatus::GRADUATED])->fetchAll(PDO::FETCH_KEY_PAIR);
$years = array_column($history, 'semester_year');

// title => [chart, function that draws it, headings of the table, rows, title of the chart]
$sections = [
    'Total # of Each User Type' => ['user_amount', 'drawPie', 'User Type', 'Total Amount', $users],
    'Current Students by Type' => ['student_amount', 'drawPie', 'Student Type', 'Total Amount', $students],
    'Major Information' => ['majors', 'drawBars', 'Major Name', 'Total Students In Each Major', $majors],
    'Minor Information' => ['minors', 'drawBars', 'Minor Name', 'Total Students In Each Minor', $minors],
    'Faculty Information' => ['faculty', 'drawBars', 'Department Name', 'Total Faculty In Each Department', $faculty],
];

page_start('Statistics', ['charts']);
heading('Growth Since ' . $years[0]);
draw_chart('growth', 'drawGrowth', 'chart', [
    array_map(fn ($year) => Season::FALL . " $year", $years),
    array_column($history, 'students'),
    array_map(fn ($year) => $graduates[$year + 1] ?? 0, $years),
]);
foreach ($sections as $title => [$id, $draw, $name, $total, $rows]) {
    heading($title);
    data_table([$name => 'name', $total => 'total'], $rows);
    draw_chart($id, $draw, $draw === 'drawPie' ? 'chart-pie' : 'chart-bars', [array_column($rows, 'name'), array_column($rows, 'total'), strtoupper($total)]);
}
page_end();
