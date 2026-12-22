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

![The home page of Winterhold University](docs/home.png)

## Run It Locally
You need [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```bash
cp .env.example .env
docker compose up -d --build
```

Then open http://localhost:8080

The database fills itself with fake students, professors and classes from 2017 to 2027. These logins all use the `DEMO_PASSWORD` from your `.env` file:

| Login | Email |
|---|---|
| Student | `student@winterhold.example` |
| Faculty | `faculty@winterhold.example` |
| Researcher | `researcher@winterhold.example` |
| Admin | `admin@winterhold.example` |

To stop the site:
```bash
docker compose down
```

To start over with fresh data (this deletes your changes):
```bash
docker compose run --rm seed php /opt/winterhold/database/seed.php --fresh
```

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
