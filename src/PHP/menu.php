<?php
// Side menus per role: [page, label, icon]. Drawn by page_start() in layout.php.

const MENUS = [
    'Admin' => [
        ['admin.php', 'Admin Homepage', 'home'],
        ['majors.php', 'Majors', 'majors'],
        ['minors.php', 'Minors', 'minors'],
        ['departments.php', 'Departments', 'departments'],
        ['home_course_catolog.php', 'Course Catalog', 'catalog'],
        ['new_course.php', 'Create New Course', 'add'],
        ['home_master_schedule.php', 'Master Schedule', 'schedule'],
        ['academic_calendar.php', 'Academic Calendar', 'calendar'],
        ['view_all_users.php', 'All Users', 'search'],
        ['view_students.php', 'Students', 'search'],
        ['view_faculty.php', 'Faculty', 'search'],
        ['add_user.php', 'Add User', 'add'],
        ['advisors.php', 'Advisors', 'advisors'],
        ['student_hold.php', 'Student hold', 'holds'],
        ['semester.php', 'Semester Info', 'clock'],
        ['time_slot.php', 'Time Slot', 'clock'],
        ['../logout.php', 'Log Out', 'logout'],
    ],
    'Faculty' => [
        ['faculty.php', 'Faculty Homepage', 'home'],
        ['majors.php', 'Majors', 'majors'],
        ['minors.php', 'Minors', 'minors'],
        ['departments.php', 'Departments', 'departments'],
        ['home_course_catolog.php', 'Course Catalog', 'catalog'],
        ['home_master_schedule.php', 'Master Schedule', 'schedule'],
        ['academic_calendar.php', 'Academic Calendar', 'calendar'],
        ['faculty_schedule.php', 'View Current Schedule', 'classes'],
        ['advisor.php', 'Advising', 'advisors'],
        ['semester.php', 'Semester Info', 'clock'],
        ['../logout.php', 'Log Out', 'logout'],
    ],
    'Researcher' => [
        ['researcher.php', 'Researcher Homepage', 'home'],
        ['majors.php', 'Majors', 'majors'],
        ['minors.php', 'Minors', 'minors'],
        ['departments.php', 'Departments', 'departments'],
        ['home_course_catolog.php', 'Course Catalog', 'catalog'],
        ['home_master_schedule.php', 'Master Schedule', 'schedule'],
        ['academic_calendar.php', 'Academic Calendar', 'calendar'],
        ['stats.php', 'Winterhold Statistics', 'stats'],
        ['semester.php', 'Semester Info', 'clock'],
        ['../logout.php', 'Log Out', 'logout'],
    ],
    'Student' => [
        ['student.php', 'Student Homepage', 'home'],
        ['majors.php', 'Majors', 'majors'],
        ['minors.php', 'Minors', 'minors'],
        ['departments.php', 'Departments', 'departments'],
        ['home_course_catolog.php', 'Course Catalog', 'catalog'],
        ['home_master_schedule.php', 'Master Schedule', 'schedule'],
        ['academic_calendar.php', 'Academic Calendar', 'calendar'],
        ['view_transcript.php', 'View Transcript', 'transcript'],
        ['view_degree.php', 'View Degree Audit', 'audit'],
        ['view_holds.php', 'View Holds', 'holds'],
        ['add_course_student.php', 'View Current Schedule', 'classes'],
        ['advisor.php', 'Advisor', 'advisors'],
        ['changemajorsminors.php', 'Change Major/Minor', 'change'],
        ['semester.php', 'Semester Info', 'clock'],
        ['../logout.php', 'Log Out', 'logout'],
    ],
    'Visitor' => [
        ['../../home.html', 'Home', 'home'],
        ['majors.php', 'Majors', 'majors'],
        ['minors.php', 'Minors', 'minors'],
        ['departments.php', 'Departments', 'departments'],
        ['home_course_catolog.php', 'Course Catalog', 'catalog'],
        ['home_master_schedule.php', 'Master Schedule', 'schedule'],
        ['academic_calendar.php', 'Academic Calendar', 'calendar'],
    ],
];

function menu_items(string $role): array
{
    global $db;

    $items = MENUS[$role];
    if ($role === 'Student') {
        // Graduate students have no minor, so they get their own page.
        $type = db_run($db, 'select student_type from student where student_id = ?', [$_SESSION['sess_user_id']])->fetchColumn();
        if ($type === 'Graduate') {
            $at = array_search('changemajorsminors.php', array_column($items, 0), true);
            $items[$at][0] = 'changemajors.php';
        }
    }
    return $items;
}

const MENU_ICONS = [
    'home' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>',
    'majors' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>',
    'minors' => '<svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12" /><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z" /></svg>',
    'departments' => '<svg class="h-5 w-5 text-white" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" /><path d="M5 4h4l3 3h7a2 2 0 0 1 2 2v8a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-11a2 2 0 0 1 2 -2" /><line x1="12" y1="10" x2="12" y2="16" /><line x1="9" y1="13" x2="15" y2="13" /></svg>',
    'catalog' => '<svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><rect x="8" y="2" width="8" height="4" rx="1" ry="1" /></svg>',
    'add' => '<svg class="h-5 w-5 text-white" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" /><rect x="4" y="4" width="16" height="16" rx="2" /><line x1="9" y1="12" x2="15" y2="12" /><line x1="12" y1="9" x2="12" y2="15" /></svg>',
    'schedule' => '<svg class="h-5 w-5 text-white" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" /><polyline points="9 11 12 14 20 6" /><path d="M20 12v6a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h9" /></svg>',
    'calendar' => '<svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2" /><line x1="16" y1="2" x2="16" y2="6" /><line x1="8" y1="2" x2="8" y2="6" /><line x1="3" y1="10" x2="21" y2="10" /></svg>',
    'search' => '<svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" /></svg>',
    'advisors' => '<svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="8.5" cy="7" r="4" /><polyline points="17 11 19 13 23 9" /></svg>',
    'holds' => '<svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" /><polyline points="17 21 17 13 7 13 7 21" /><polyline points="7 3 7 8 15 8" /></svg>',
    'clock' => '<svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" /></svg>',
    'logout' => '<svg class="h-5 w-5 text-white" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" /><path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2" /><path d="M7 12h14l-3 -3m0 6l3 -3" /></svg>',
    'classes' => '<svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>',
    'stats' => '<svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>',
    'transcript' => '<svg class="h-5 w-5 text-white" <svg viewBox="0 0 24 24" width="24" height="24" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2" /><rect x="7" y="7" width="3" height="9" /><rect x="14" y="7" width="3" height="5" /></svg>',
    'audit' => '<svg class="h-5 w-5 text-white" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z"/><rect x="3" y="4" width="18" height="16" rx="3" /><circle cx="9" cy="10" r="2" /><line x1="15" y1="8" x2="17" y2="8" /><line x1="15" y1="12" x2="17" y2="12" /><line x1="7" y1="16" x2="17" y2="16" /></svg>',
    'change' => '<svg class="h-5 w-5 text-white" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z"/><polyline points="16 3 20 7 16 11" /><line x1="10" y1="7" x2="20" y2="7" /><polyline points="8 13 4 17 8 21" /><line x1="4" y1="17" x2="13" y2="17" /></svg>',
];
