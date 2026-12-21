<?php
// Every fixed value that has a meaning, by name. Loaded by auth.php and by
// database/seed.php. Values in quotes are stored in the database as written here.

// ------------------------------------------------------------------ people

final class Role
{
    const ADMIN = 'Admin';
    const FACULTY = 'Faculty';
    const RESEARCHER = 'Researcher';
    const STUDENT = 'Student';
    const VISITOR = 'Visitor';      // not logged in, so never stored
    const ACCOUNTS = [self::STUDENT, self::FACULTY, self::ADMIN, self::RESEARCHER];
}

// Each role has its own range of user IDs, starting after these numbers.
const USER_ID_BASE = [Role::ADMIN => 1000000, Role::FACULTY => 2000000, Role::RESEARCHER => 3000000, Role::STUDENT => 5000000];
const USER_ID_RANGE = 1000000;

const FULL_ACCESS = 'Full Access';
const RESTRICTED_ACCESS = 'Restricted Access';

final class Level
{
    const UNDERGRADUATE = 'Undergraduate';
    const GRADUATE = 'Graduate';
    const ALL = [self::UNDERGRADUATE, self::GRADUATE];
}

final class Load
{
    const FULL_TIME = 'Full-Time';
    const PART_TIME = 'Part-Time';
    const ALL = [self::FULL_TIME, self::PART_TIME];
    // The database keeps full-time and part-time people in separate tables
    const TABLE_PREFIX = [self::FULL_TIME => 'full_time', self::PART_TIME => 'part_time'];
}

final class StudentStatus
{
    const ACTIVE = 'Active';
    const GRADUATED = 'Graduated';
    const LEFT = 'Left';
    const ALL = [self::ACTIVE, self::GRADUATED, self::LEFT];
}

final class Rank
{
    const CHAIR = 'Chair';
    const PROFESSOR = 'Professor';
}

// Classes a professor may teach per semester. Chairs do not teach.
const TEACHING_LIMITS = [Load::FULL_TIME => 4, Load::PART_TIME => 2];
const PERCENT_TIME = [Load::FULL_TIME => '100%', Load::PART_TIME => '50%'];

// The personal details an admin fills in: the label and the
// browser's check of each column of the user table, in groups of fields that stand side by side.
const USER_FIELDS = [
    [
        'first_name' => ['First name', 'pattern' => '[a-zA-Z]{1,30}', 'title' => 'First name must be max 30 characters and contain letters only'],
        'last_name' => ['Last name', 'pattern' => '[a-zA-Z]{1,30}', 'title' => 'Last name must be max 30 characters and contain letters only'],
    ],
    [
        'date_of_birth' => ['Date of Birth (MM/DD/YYYY)', 'pattern' => '[0-9\/]{8,10}', 'title' => 'MM/DD/YYYY'],
    ],
    [
        'address' => ['Address', 'pattern' => "[A-Za-z0-9 ,#'\\/.]{3,50}", 'title' => 'Address must be between 3-50 characters'],
        'city' => ['City', 'pattern' => '[a-zA-Z\- ]{2,30}', 'title' => 'City must be between 2-30 characters'],
        'state' => ['State', 'pattern' => '[A-Z]{2}', 'title' => 'Must be two characters only'],
        'zip' => ['Zip', 'pattern' => '[0-9]{5}', 'title' => 'Must be 5 characters and numbers only allowed'],
    ],
];

// --------------------------------------------------------------- semesters

/** Values of semester.term_status. Past semesters have none (null). */
final class Term
{
    const CURRENT = 'current';
    const REGISTRATION = 'registration';
    const PAST = null;
}

final class Season
{
    const FALL = 'Fall';
    const SPRING = 'Spring';
}

const DISPLAY_DATE = 'n/j/Y';       // 9/7/2026
const ATTENDANCE_DATE = 'm/d/Y';    // 09/07/2026
const DATABASE_DATE = 'Y-m-d';      // 2026-09-07
const CLOCK_TIME = 'g:ia';          // 9:30am

const DAY_NAMES = ['M' => 'Monday', 'T' => 'Tuesday', 'W' => 'Wednesday', 'R' => 'Thursday', 'F' => 'Friday'];

// ------------------------------------------------------ grades and degrees

const GRADE_POINTS = [
    'A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7, 'C+' => 2.3,
    'C' => 2.0, 'C-' => 1.7, 'D+' => 1.3, 'D' => 1.0, 'D-' => 0.7, 'F' => 0.0,
];
const PASSING_GRADE = 'C';          // a lower grade can be retaken
const FAILING_GRADE = 'F';          // earns no credits
const WITHDRAWN = 'W';              // stays on the transcript, counts for nothing

const YEAR_NAMES = ['Freshman', 'Sophomore', 'Junior', 'Senior'];
const CREDITS_PER_YEAR = 30;
const MIN_UNDERGRADUATE_CREDITS = 100;      // programs with fewer credits are graduate programs

const MASTER = 'Master';
const DOCTORATE = 'Ph.D.';

// ------------------------------------------------------ courses and classes

const COURSE_NUMBER_DIGITS = 4;             // CS4720 is number 4720
const FIRST_GRADUATE_COURSE = 6000;
const MAX_COURSE_CREDITS = 20;
const MAX_COURSE_DESCRIPTION = 300;

const MAX_CLASSES = 4;                      // per student, per semester
const MAX_CLASS_SEATS = 30;                 // the size of the largest room
const CRN_STEP = 5;                         // class numbers go up in fives

final class Building
{
    const LAB = 1;
    const LECTURE = 2;
    const OFFICE = 3;
    const CLASSROOMS = [self::LAB, self::LECTURE];
    // Table with the rooms of each building
    const ROOM_TABLES = [self::LAB => 'lab', self::LECTURE => 'lecture', self::OFFICE => 'office'];
}

final class Attendance
{
    const PRESENT = 'Present';
    const ABSENT = 'Absent';
    const ALL = [self::ABSENT, self::PRESENT];
}

// ------------------------------------------------------------------- pages

const SCHOOL_NAME = 'Winterhold University';
const ALL_DEPARTMENTS = 'All Departments';
const ALL = 'All';
const PAGE_SIZE = 50;               // people per page in long lists
const SUCCESS_POPUP_MS = 2000;
const REMINDER_POPUP_MS = 1500;

final class Http
{
    const BAD_REQUEST = 400;
    const FORBIDDEN = 403;
    const NOT_FOUND = 404;
    const METHOD_NOT_ALLOWED = 405;
    const UNAVAILABLE = 503;
}

const DUPLICATE_KEY = '23000';      // the database's error code for a value that must be unique
