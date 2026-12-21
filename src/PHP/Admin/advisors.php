<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$advisors = db_all($db, 'select advisor.faculty_id, first_name, last_name, department_name, count(*) as number_of_students from advisor
    inner join department_faculty on department_faculty.faculty_id = advisor.faculty_id
    inner join department on department.department_id = department_faculty.department_id
    inner join user on user.user_id = advisor.faculty_id
    where department_name = coalesce(?, department_name)
    group by advisor.faculty_id, first_name, last_name, department_name
    order by department_name', [chosen_department()]);

page_start('Advisors');
department_filter($db);
heading('Advisors');
data_table([
    'Faculty ID' => 'faculty_id',
    'First Name' => 'first_name',
    'Last Name' => 'last_name',
    'Department Name' => 'department_name',
    'Number of Students' => 'number_of_students',
    'View Students' => fn ($advisor) => post_button('View Students', 'advisor_students.php', ['user_id' => $advisor['faculty_id']]),
], $advisors);
page_end();
