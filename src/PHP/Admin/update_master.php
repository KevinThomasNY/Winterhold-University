<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$query_courses = 'select class_section.crn, class_section.course_name, course.course_id, department.department_name,  class_section.section, user.first_name, user.last_name, building.building_name, room.room_number, ts_day.day_id, period.period_start, period.period_end, semester.semester_name, class_section.available_seats   from class_section
inner join department_faculty on class_section.faculty_id = department_faculty.faculty_id
inner join department on department_faculty.department_id = department.department_id
inner join faculty on department_faculty.faculty_id = faculty.faculty_id
inner join user on faculty.faculty_id = user.user_id
inner join building on class_section.building_id = building.building_id
inner join room on class_section.room_id = room.room_id
inner join course on class_section.course_name = course.course_name
inner join time_slot on class_section.time_slot_id = time_slot.time_slot_id
inner join ts_day on time_slot.day_id = ts_day.time_slot_day
inner join period on time_slot.period_id = period.period_id
inner join semester on class_section.semester_id = semester.semester_id
where class_section.semester_id = (select semester_id from semester where term_status = "registration")
order by course.course_id';
$courses_statement = $db->prepare($query_courses);
$courses_statement->execute();
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();

page_start('Master Schedule', ['tables']);
?>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Update <?= e(term_label(term($db, 'registration'))) ?> Master Schedule</span>
        <div class="mx-8 my-4 flex flex-col">
            <table id="example">
                <thead>
                    <tr>
                        <th> CRN </th>
                        <th> Course Name </th>
                        <th> Course # </th>
                        <th> Department </th>
                        <th> Section </th>
                        <th> Professor </th>
                        <th> Building </th>
                        <th> Room # </th>
                        <th> DAY </th>
                        <th> Start Time </th>
                        <th> End Time </th>
                        <th> Semester </th>
                        <th> Avaliable Seats </th>
                        <th> Edit Class </th>
                        <th> Drop Course </th>
                    </tr>
                </thead>
                <tbody> <?php foreach ($courses as $course) : ?> <tr class="hover:bg-gray-50">
                        <td><?php echo e($course['crn']); ?> </td>
                        <td><?php echo e($course['course_name']); ?> </td>
                        <td><?php echo e($course['course_id']); ?> </td>
                        <td><?php echo e($course['department_name']); ?> </td>
                        <td><?php echo e($course['section']); ?> </td>
                        <td><?php echo e($course['first_name']." ".$course['last_name']); ?> </td>
                        <td><?php echo e($course['building_name']); ?> </td>
                        <td><?php echo e($course['room_number']); ?> </td>
                        <td><?php echo e($course['day_id']); ?> </td>
                        <td><?php echo e($course['period_start']); ?> </td>
                        <td><?php echo e($course['period_end']); ?> </td>
                        <td><?php
                        $str = $course['semester_name'];
                        echo e(substr($str, 0, strlen($str) - 2). ' '. substr($str,strlen($str)-2));
                        ?> </td>
                        <td><?php echo seats_left($db, $course['crn'], $course['available_seats']); ?> </td>
                        <td> <form action="update_class.php" method="post"><?= csrf_field() ?>
                                        <input type="hidden" name="crn" value="<?php echo e($course['crn']) ?>" />
                                        <input type="submit" name="whatever" value="Edit" id="hyperlink-style-button" />
                                    </form></td>
                        <td><form class="inline" method="post" action="drop_class.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?php echo e($course['crn']) ?>"><button type="submit" class="font-medium text-red-600  hover:underline">Delete Class</button></form></td>
                    </tr><?php endforeach; ?> </tbody>
            </table>
        </div>
<?php page_end(['Add Class to Master Schedule' => 'add_class.php', 'Go Back to View Master Schedule' => 'home_master_schedule.php']);
