# Winterhold University
## Table of Contents
- [About](#about)
- [Run It Locally](#run-it-locally)
- [Project Description](#project-description)
- [Client Software](#client-software)
- [Server-Side Software](#server-side-software)
- [Download 3D Model](#download-3d-model)

## About: 
Web-based Registration System for a University
The original 2022 site is no longer online, but you can run it locally with Docker.

![Screenshot 2022-05-24 140034](https://user-images.githubusercontent.com/50027160/170102311-61eaef56-79ae-4d08-a3e1-f84f91a7e5f0.png)

## Run It Locally
You need [Docker Desktop](https://www.docker.com/products/docker-desktop/). PHP and MySQL run inside it.

```bash
cp .env.example .env
docker compose up -d --build
```

Open http://localhost:8080. The first start builds the database and fills it with fake people, classes and grades.

Log in with any of these accounts. The password is `DEMO_PASSWORD` in your `.env` file.

| Role | Email |
|---|---|
| Student, junior with an empty schedule for next semester | `student@winterhold.example` |
| Student, new this fall | `freshman@winterhold.example` |
| Student, about to graduate | `senior@winterhold.example` |
| Student, failing and on hold | `struggling@winterhold.example` |
| Student, graduate program | `graduate@winterhold.example` |
| Student, already graduated | `alumni@winterhold.example` |
| Faculty, four classes with grades to enter | `faculty@winterhold.example` |
| Researcher | `researcher@winterhold.example` |
| Admin | `admin@winterhold.example` |

### The demo data

The data covers Fall 2017 to Spring 2027: about 2,300 students (1,000 of them current), 70 professors, 2,900 classes and 44,000 enrollments. Fall 2026 is the current semester and Spring 2027 is open for registration. Every reset creates exactly the same data.

- All people are invented, and so are their grades. Course descriptions, and the courses added since 2022, were written for this project.
- `database/seed.php` plays the school semester by semester: students arrive, register, fail, retake, change majors, graduate or leave. It uses the names in `database/people.php` and the courses, majors and rooms in `database/catalog.sql`.
- Semester dates come from `src/PHP/calendar.php`, which works them out for any year.

To move on, an admin opens **Semester Info** and starts the next semester. This only works once every grade of the current semester is entered. It cannot be undone, except by resetting the demo data.

| Task | Command |
|---|---|
| Stop the site (keeps data) | `docker compose down` |
| Reset to the original demo data (**deletes your changes**) | `docker compose run --rm seed php /opt/winterhold/database/seed.php --fresh` |
| View PHP errors | `docker compose logs -f web` |
| Open phpMyAdmin at http://localhost:8081 | `docker compose --profile tools up -d` |

> **Not ready for the internet yet.** The pages themselves are protected (see below), but a public site also needs HTTPS, a limit on login attempts and regular resets of the demo data. Docker only accepts connections from your own computer.

### Security

- Every page behind the login starts with `src/PHP/auth.php`, which checks the user's role. Students can only change their own records, and faculty can only open their own classes, students and advisees.
- Passwords are stored as hashes and never shown. An admin can set a new one from the user's edit page; leaving the field blank keeps the current one.
- Queries use bound parameters, and output is escaped with `e()` (HTML) or `js()` (JavaScript).
- Every change is sent as a form with a CSRF token, so links cannot change data.

### School rules

All rules live in `src/PHP/rules.php`:

- **Registration:** at most 4 classes, no holds, no overlapping times, a free seat, and the right level (undergraduate or graduate).
- **Prerequisites:** need the minimum grade, or the course must be in progress this semester.
- **Retakes:** allowed after a grade below C. Only the best grade counts.
- **GPA:** weighted by credits, and only for finished semesters.
- **Scheduling:** a professor or room cannot be booked twice at overlapping times. Full-time professors teach up to 4 classes, part-time up to 2, and chairs none.
- **Withdrawals:** a `W` stays on the transcript but counts for nothing.
- **Graduation:** when a semester ends, students who have met every major and minor requirement and have enough credits graduate. Only current students can register.
- **Deletes:** a course, class or professor cannot be deleted once students have taken the classes, because that would erase their grades.

### How the code is organised

| Where in `src/PHP` | What it does |
|---|---|
| `Admin`, `Faculty`, `Researcher`, `Student`, `Visitor` | One file per address. Checks the role and says whose data to show |
| `pages` | Pages that several roles share |
| `constants.php` | Every fixed value with a name: roles, limits, grades, statuses |
| `db.php`, `queries.php` | Short database functions, and the queries that several pages use |
| `rules.php`, `calendar.php` | The school rules and the semester dates |
| `auth.php` | Login, security and reading form input. Loads all the files above and below |
| `layout.php`, `menu.php`, `icons.php` | The frame around every page, the side menus and the icons |
| `components.php` | Tables, form fields, buttons and popups |

A new page looks like this:

```php
<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);

page_start('Minors');
heading('Minors');
data_table(['Minor Name' => 'minor_name', 'Department' => 'department_name'], minor_list($db));
page_end();
```

`data_table()` takes the heading and database column of each table column. Use a function instead of a column name for links and buttons. A number or word with a meaning belongs in `constants.php`, not in a page.

## Project Description:
This is a full stack website built for a System Design and Implementation class. The goal was to recreate a college registration system. There are 4 different logins: student, faculty, researcher, and admin. Students have the ability to register for classes. However, students cannot register for classes if they have a hold on their account, if they're taking another class at the same time, if there are no more available seats, if they do not meet the prerequisite requirements for the class, if they already took the course, if they exceed the credit limit, or if they are taking a graduate course as an undergraduate student and vice versa. Faculty have the ability to take attendance and assign grades to their students. Also, if the faculty member is an advisor, they can view the students' transcript. Researchers can view stats about Winterhold University. The stats include the total number of users, undergrad vs graduate student amount, total students in each major/minor, and total faculty members in each department. The admin has the authority. They can create courses for the course catalog, add/drop classes to the master schedule, add/drop classes to a student's schedule, add/remove holds to a student, and create new users.

## Client Software: 
(Frontend)
- HTML5 (Hypertext Markup Language)
- CSS3 (Cascading Style Sheets)
- JavaScript
  - Three.js library for importing a 3D animated model
  - Chart.js used in the researcher login

## Server-Side Software: 
(Backend)
- PHP (Hypertext Preprocessor)
- MySQL (Database)

<img align="left" alt="HTML5" width="26px" src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/html5/html5-original.svg" style="padding-right:10px;" />
<img align="left" alt="CSS3" width="26px" src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/css3/css3-original.svg" style="padding-right:10px;" />
<img align="left" alt="JavaScript" width="26px" src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/javascript/javascript-original.svg" style="padding-right:10px;" />
<img align="left" alt="PHP" width="31px" src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/php/php-original.svg" style="padding-right:10px;" />
<img align="left" alt="sql" width="31px" src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/mysql/mysql-original-wordmark.svg" style="padding-right:10px;" /> <br>

## Download 3D Model:
- Download: [Click Here](https://github.com/KevinThomasNY/Winterhold-University/blob/master/src/resources/models/Winterhold3DModel.glb)
- The file is in .glb format
- You can open the file in Blender or other 3D software
-  The model is 100% free and you can use it without restrictions

<img src="src/resources/images/logininHome.png">                
