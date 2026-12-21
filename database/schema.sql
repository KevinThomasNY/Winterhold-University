-- Rebuilt from the March 2022 dump in this repo's git history, updated to match
-- the columns the PHP code uses. Differences from that dump:
--   * Every table has a primary key. MySQL 8.4 rejects foreign keys that point
--     at non-unique columns, which the old schema relied on.
--   * attendance has `record` and `todays_date` (one record per class per day).
--   * forgot_pw is new; the dump predates it.
--   * login.email is unique and login.password is long enough to hold a hash.
--   * The enrollment table is gone; no page ever used it.
--   * semester.term_status marks the current semester and the one open for
--     registration. All other semesters are in the past.
--   * class_section.available_seats is the size of the class. Free seats are
--     that number minus the enrolled students.
--   * student_status, course_description and calendar_event are new.
--   * student_history.grade 'W' is a withdrawal. It counts for nothing.

CREATE TABLE `user` (
  `user_id` int NOT NULL,
  `first_name` varchar(30) NOT NULL,
  `last_name` varchar(30) NOT NULL,
  `date_of_birth` varchar(10) NOT NULL,
  `address` varchar(50) NOT NULL,
  `city` varchar(30) NOT NULL,
  `state` char(2) NOT NULL,
  `zip` char(5) NOT NULL,
  `user_type` varchar(20) NOT NULL,
  PRIMARY KEY (`user_id`)
);

CREATE TABLE `login` (
  `user_id` int NOT NULL,
  `email` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` varchar(20) NOT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY (`email`),
  FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
);

CREATE TABLE `administrator` (
  `admin_id` int NOT NULL,
  `privilege_status` varchar(20) NOT NULL,
  PRIMARY KEY (`admin_id`),
  FOREIGN KEY (`admin_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
);

CREATE TABLE `institutional_researcher` (
  `researcher_id` int NOT NULL,
  `privilege_status` varchar(20) NOT NULL,
  PRIMARY KEY (`researcher_id`),
  FOREIGN KEY (`researcher_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
);

CREATE TABLE `faculty` (
  `faculty_id` int NOT NULL,
  `f_rank` varchar(20) NOT NULL,
  `faculty_type` varchar(20) NOT NULL,
  PRIMARY KEY (`faculty_id`),
  FOREIGN KEY (`faculty_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
);

CREATE TABLE `full_time_faculty` (
  `faculty_id` int NOT NULL,
  `current_courses` int NOT NULL,
  PRIMARY KEY (`faculty_id`),
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`faculty_id`) ON DELETE CASCADE
);

CREATE TABLE `part_time_faculty` (
  `faculty_id` int NOT NULL,
  `current_courses` int NOT NULL,
  PRIMARY KEY (`faculty_id`),
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`faculty_id`) ON DELETE CASCADE
);

CREATE TABLE `building` (
  `building_id` int NOT NULL,
  `building_name` varchar(30) NOT NULL,
  `building_used` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`building_id`)
);

CREATE TABLE `room` (
  `room_id` varchar(10) NOT NULL,
  `room_number` int NOT NULL,
  `building_id` int NOT NULL,
  `room_type` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`room_id`),
  FOREIGN KEY (`building_id`) REFERENCES `building` (`building_id`)
);

CREATE TABLE `lab` (
  `room_id` varchar(10) NOT NULL,
  `num_seats` int NOT NULL,
  PRIMARY KEY (`room_id`),
  FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`)
);

CREATE TABLE `lecture` (
  `room_id` varchar(10) NOT NULL,
  `num_seats` int NOT NULL,
  PRIMARY KEY (`room_id`),
  FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`)
);

CREATE TABLE `office` (
  `room_id` varchar(10) NOT NULL,
  `num_seats` int NOT NULL,
  PRIMARY KEY (`room_id`),
  FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`)
);

CREATE TABLE `day` (
  `day_id` varchar(10) NOT NULL,
  PRIMARY KEY (`day_id`)
);

CREATE TABLE `period` (
  `period_id` varchar(6) NOT NULL,
  `period_start` varchar(10) NOT NULL,
  `period_end` varchar(10) NOT NULL,
  PRIMARY KEY (`period_id`)
);

CREATE TABLE `ts_day` (
  `time_slot_day` varchar(10) NOT NULL,
  `day_id` varchar(10) NOT NULL,
  PRIMARY KEY (`time_slot_day`),
  FOREIGN KEY (`day_id`) REFERENCES `day` (`day_id`)
);

CREATE TABLE `time_slot` (
  `time_slot_id` varchar(15) NOT NULL,
  `day_id` varchar(10) DEFAULT NULL,
  `period_id` varchar(6) NOT NULL,
  PRIMARY KEY (`time_slot_id`),
  FOREIGN KEY (`day_id`) REFERENCES `ts_day` (`time_slot_day`),
  FOREIGN KEY (`period_id`) REFERENCES `period` (`period_id`)
);

CREATE TABLE `semester` (
  `semester_id` varchar(10) NOT NULL,
  `semester_name` varchar(15) NOT NULL,
  `semester_year` int NOT NULL,
  `semester_start_time` varchar(20) NOT NULL,
  `semester_end_time` varchar(20) NOT NULL,
  `registration_date` varchar(20) NOT NULL,
  `drop_course` varchar(20) NOT NULL,
  `grade_due` varchar(20) NOT NULL,
  `term_status` enum('current', 'registration') DEFAULT NULL,
  PRIMARY KEY (`semester_id`),
  UNIQUE KEY (`semester_name`),
  UNIQUE KEY (`term_status`)
);

CREATE TABLE `calendar_event` (
  `event_id` int NOT NULL AUTO_INCREMENT,
  `semester_id` varchar(10) NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `event_name` varchar(100) NOT NULL,
  PRIMARY KEY (`event_id`),
  FOREIGN KEY (`semester_id`) REFERENCES `semester` (`semester_id`) ON DELETE CASCADE
);

CREATE TABLE `hold` (
  `hold_id` int NOT NULL,
  `hold_type` varchar(20) NOT NULL,
  PRIMARY KEY (`hold_id`)
);

CREATE TABLE `department` (
  `department_id` int NOT NULL,
  `department_name` varchar(50) NOT NULL,
  `chair_faculty_id` int NOT NULL,
  `room_id` varchar(10) NOT NULL,
  `email` varchar(50) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `chair_name` varchar(40) NOT NULL,
  `secretary` varchar(40) NOT NULL,
  PRIMARY KEY (`department_id`),
  FOREIGN KEY (`chair_faculty_id`) REFERENCES `faculty` (`faculty_id`) ON DELETE CASCADE
);

CREATE TABLE `department_faculty` (
  `department_id` int NOT NULL,
  `faculty_id` int NOT NULL,
  `date_of_appointment` varchar(20) NOT NULL,
  `percent_time` varchar(5) DEFAULT NULL,
  PRIMARY KEY (`department_id`, `faculty_id`),
  FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`),
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`faculty_id`) ON DELETE CASCADE
);

CREATE TABLE `course` (
  `course_id` varchar(10) NOT NULL,
  `course_name` varchar(100) DEFAULT NULL,
  `course_credits` varchar(2) NOT NULL,
  `department_id` int NOT NULL,
  `course_description` varchar(300) DEFAULT NULL,
  PRIMARY KEY (`course_id`),
  UNIQUE KEY (`course_name`),
  FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`)
);

CREATE TABLE `prerequite` (
  `course_id` varchar(10) NOT NULL,
  `prereq_id` varchar(10) NOT NULL,
  `minimum_grade` varchar(2) DEFAULT NULL,
  PRIMARY KEY (`course_id`, `prereq_id`),
  FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE,
  FOREIGN KEY (`prereq_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE
);

CREATE TABLE `major` (
  `major_id` int NOT NULL,
  `major_name` varchar(100) DEFAULT NULL,
  `department_id` int NOT NULL,
  `number_of_credits` varchar(3) DEFAULT NULL,
  PRIMARY KEY (`major_id`),
  FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`)
);

CREATE TABLE `major_requirements` (
  `major_id` int NOT NULL,
  `course_id` varchar(10) NOT NULL,
  `min_grade` varchar(2) DEFAULT NULL,
  PRIMARY KEY (`major_id`, `course_id`),
  FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`),
  FOREIGN KEY (`major_id`) REFERENCES `major` (`major_id`)
);

CREATE TABLE `minor` (
  `minor_id` int NOT NULL,
  `minor_name` varchar(50) NOT NULL,
  `department_id` int NOT NULL,
  `number_of_credits` varchar(3) DEFAULT NULL,
  PRIMARY KEY (`minor_id`),
  FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`)
);

CREATE TABLE `minor_requirements` (
  `minor_id` int NOT NULL,
  `course_id` varchar(10) NOT NULL,
  `min_grade` varchar(2) DEFAULT NULL,
  PRIMARY KEY (`minor_id`, `course_id`),
  FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`),
  FOREIGN KEY (`minor_id`) REFERENCES `minor` (`minor_id`)
);

CREATE TABLE `student` (
  `student_id` int NOT NULL,
  `student_type` varchar(15) NOT NULL,
  `student_status` enum('Active', 'Graduated', 'Left') NOT NULL DEFAULT 'Active',
  `status_date` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`student_id`),
  KEY (`student_status`),
  FOREIGN KEY (`student_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE
);

CREATE TABLE `undergraduate_student` (
  `student_id` int NOT NULL,
  `student_year` varchar(20) NOT NULL,
  `department_id` int NOT NULL,
  `student_type` varchar(20) NOT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE,
  FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`) ON DELETE CASCADE
);

CREATE TABLE `full_time_undergraduate_student` (
  `student_id` int NOT NULL,
  `current_credits` int NOT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`student_id`) REFERENCES `undergraduate_student` (`student_id`) ON DELETE CASCADE
);

CREATE TABLE `part_time_undergraduate_student` (
  `student_id` int NOT NULL,
  `current_credits` int NOT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`student_id`) REFERENCES `undergraduate_student` (`student_id`) ON DELETE CASCADE
);

CREATE TABLE `graduate_student` (
  `student_id` int NOT NULL,
  `student_type` varchar(20) NOT NULL,
  `department_id` int NOT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE,
  FOREIGN KEY (`department_id`) REFERENCES `department` (`department_id`) ON DELETE CASCADE
);

CREATE TABLE `full_time_graduate_student` (
  `student_id` int NOT NULL,
  `current_credits` int NOT NULL,
  `program` varchar(20) NOT NULL,
  `year` smallint NOT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`student_id`) REFERENCES `graduate_student` (`student_id`) ON DELETE CASCADE
);

CREATE TABLE `part_time_graduate_student` (
  `student_id` int NOT NULL,
  `current_credits` int NOT NULL,
  `program` varchar(20) NOT NULL,
  `year` smallint NOT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`student_id`) REFERENCES `graduate_student` (`student_id`) ON DELETE CASCADE
);

CREATE TABLE `student_major` (
  `major_id` int NOT NULL,
  `student_id` int NOT NULL,
  `date_added` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`major_id`) REFERENCES `major` (`major_id`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE
);

CREATE TABLE `student_minor` (
  `minor_id` int NOT NULL,
  `student_id` int NOT NULL,
  `date_added` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`student_id`),
  FOREIGN KEY (`minor_id`) REFERENCES `minor` (`minor_id`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE
);

CREATE TABLE `student_hold` (
  `student_id` int NOT NULL,
  `hold_id` int NOT NULL,
  `date_added` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`student_id`, `hold_id`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE,
  FOREIGN KEY (`hold_id`) REFERENCES `hold` (`hold_id`) ON DELETE CASCADE
);

CREATE TABLE `advisor` (
  `faculty_id` int NOT NULL,
  `student_id` int NOT NULL,
  `date_of_assignment` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`faculty_id`, `student_id`),
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`faculty_id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE
);

CREATE TABLE `class_section` (
  `crn` int NOT NULL,
  `course_name` varchar(100) DEFAULT NULL,
  `section` varchar(3) NOT NULL,
  `faculty_id` int NOT NULL,
  `building_id` int NOT NULL,
  `room_id` varchar(10) NOT NULL,
  `semester_id` varchar(10) NOT NULL,
  `time_slot_id` varchar(15) NOT NULL,
  `available_seats` int NOT NULL,
  PRIMARY KEY (`crn`),
  FOREIGN KEY (`course_name`) REFERENCES `course` (`course_name`) ON DELETE CASCADE,
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`faculty_id`) ON DELETE CASCADE,
  FOREIGN KEY (`building_id`) REFERENCES `building` (`building_id`),
  FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`),
  FOREIGN KEY (`time_slot_id`) REFERENCES `time_slot` (`time_slot_id`),
  FOREIGN KEY (`semester_id`) REFERENCES `semester` (`semester_id`)
);

CREATE TABLE `faculty_history` (
  `faculty_id` int NOT NULL,
  `crn` int NOT NULL,
  `semester_id` varchar(10) NOT NULL,
  `course_id` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`crn`, `faculty_id`),
  FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`faculty_id`) ON DELETE CASCADE,
  FOREIGN KEY (`crn`) REFERENCES `class_section` (`crn`) ON DELETE CASCADE,
  FOREIGN KEY (`semester_id`) REFERENCES `semester` (`semester_id`),
  FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE
);

CREATE TABLE `student_history` (
  `student_id` int NOT NULL,
  `crn` int NOT NULL,
  `semester_id` varchar(10) NOT NULL,
  `course_id` varchar(10) DEFAULT NULL,
  `grade` varchar(2) DEFAULT NULL,
  PRIMARY KEY (`student_id`, `crn`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE,
  FOREIGN KEY (`crn`) REFERENCES `class_section` (`crn`) ON DELETE CASCADE,
  FOREIGN KEY (`semester_id`) REFERENCES `semester` (`semester_id`),
  FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE
);

CREATE TABLE `attendance` (
  `student_id` int NOT NULL,
  `crn` int NOT NULL,
  `record` varchar(10) NOT NULL,
  `todays_date` varchar(10) NOT NULL,
  PRIMARY KEY (`student_id`, `crn`, `todays_date`),
  FOREIGN KEY (`student_id`) REFERENCES `student` (`student_id`) ON DELETE CASCADE,
  FOREIGN KEY (`crn`) REFERENCES `class_section` (`crn`) ON DELETE CASCADE
);

CREATE TABLE `forgot_pw` (
  `email_reset` varchar(50) NOT NULL,
  KEY (`email_reset`)
);
