<?php
// Side menus per role: [page, label, icon]. Drawn by page_start() in layout.php.

// Pages that everybody has
const PROGRAM_LINKS = [
    ['majors.php', 'Majors', 'majors'],
    ['minors.php', 'Minors', 'minors'],
    ['departments.php', 'Departments', 'departments'],
    ['home_course_catolog.php', 'Course Catalog', 'catalog'],
];
const SCHEDULE_LINKS = [
    ['home_master_schedule.php', 'Master Schedule', 'schedule'],
    ['academic_calendar.php', 'Academic Calendar', 'calendar'],
];
const SEMESTER_LINK = ['semester.php', 'Semester Info', 'clock'];
const LOGOUT_LINK = ['../logout.php', 'Log Out', 'logout'];
const CHANGE_MAJOR_LINK = ['changemajors.php', 'Change Major/Minor', 'change'];
const CHANGE_MAJOR_OR_MINOR_LINK = ['changemajorsminors.php', 'Change Major/Minor', 'change'];

const MENUS = [
    Role::ADMIN => [
        ['admin.php', 'Admin Homepage', 'home'],
        ...PROGRAM_LINKS,
        ['new_course.php', 'Create New Course', 'add'],
        ...SCHEDULE_LINKS,
        ['view_all_users.php', 'All Users', 'search'],
        ['view_students.php', 'Students', 'search'],
        ['view_faculty.php', 'Faculty', 'search'],
        ['add_user.php', 'Add User', 'add'],
        ['advisors.php', 'Advisors', 'advisors'],
        ['student_hold.php', 'Student hold', 'holds'],
        SEMESTER_LINK,
        ['time_slot.php', 'Time Slot', 'clock'],
        LOGOUT_LINK,
    ],
    Role::FACULTY => [
        ['faculty.php', 'Faculty Homepage', 'home'],
        ...PROGRAM_LINKS,
        ...SCHEDULE_LINKS,
        ['faculty_schedule.php', 'View Current Schedule', 'classes'],
        ['advisor.php', 'Advising', 'advisors'],
        SEMESTER_LINK,
        LOGOUT_LINK,
    ],
    Role::RESEARCHER => [
        ['researcher.php', 'Researcher Homepage', 'home'],
        ...PROGRAM_LINKS,
        ...SCHEDULE_LINKS,
        ['stats.php', 'Winterhold Statistics', 'stats'],
        SEMESTER_LINK,
        LOGOUT_LINK,
    ],
    Role::STUDENT => [
        ['student.php', 'Student Homepage', 'home'],
        ...PROGRAM_LINKS,
        ...SCHEDULE_LINKS,
        ['view_transcript.php', 'View Transcript', 'transcript'],
        ['view_degree.php', 'View Degree Audit', 'audit'],
        ['view_holds.php', 'View Holds', 'holds'],
        ['add_course_student.php', 'View Current Schedule', 'classes'],
        ['advisor.php', 'Advisor', 'advisors'],
        CHANGE_MAJOR_OR_MINOR_LINK,
        SEMESTER_LINK,
        LOGOUT_LINK,
    ],
    Role::VISITOR => [
        ['../../home.html', 'Home', 'home'],
        ...PROGRAM_LINKS,
        ...SCHEDULE_LINKS,
    ],
];

function menu_items(PDO $db, string $role): array
{
    // Graduate students have no minor, so they get their own page
    $graduate = $role === Role::STUDENT
        && db_value($db, 'select student_type from student where student_id = ?', [signed_in('user_id')]) === Level::GRADUATE;
    return array_map(fn ($item) => $graduate && $item === CHANGE_MAJOR_OR_MINOR_LINK ? CHANGE_MAJOR_LINK : $item, MENUS[$role]);
}
