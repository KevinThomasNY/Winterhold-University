<?php
// Classes open for registration. Needs $student_id.

//Get student information
$result = db_run($db, 'select * from user
where user.user_id = ?;', [$student_id]);

while ($rows = $result->fetch()){
$first_name = $rows['first_name'];
$last_name = $rows['last_name'];
}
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

page_start('Add Class to Student\'s Schedule', ['tables']);
?>
        <h1 class="mx-8 mt-3 text-2xl text-white">Here you can add a class to <?php echo e($first_name." " . $last_name . " 's Schedule"); ?></h1>
        <form class="m-8" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
            <input type="hidden" name="student_id" value="<?= e($student_id); ?>" />
            <div class="m-4"></div>
            <div class="relative inline-block w-100 text-gray-700">
                <h2 class="text-white">Select Department:</h2>
                <select id="s_dep" name="department_name" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                    <option value="'All Departments'">All Departments</option>
                    <option value="'Accounting, Taxation & Business Law'">Accounting, Taxation & Business Law</option>
                    <option value="'American Studies/Media & Communications'">American Studies/Media & Communications</option>
                    <option value="'Biological Sciences'">Biological Sciences</option>
                    <option value="'English'">English</option>
                    <option value="'Exceptional Education & Learning'">Exceptional Education & Learning</option>
                    <option value="'History & Philosophy'">History & Philosophy</option>
                    <option value="'Mathematics, Computer & Information Science'">Mathematics, Computer & Information Science</option>
                    <option value="'Modern Languages'">Modern Languages</option>
                    <option value="'Politics, Economics & Law'">Politics, Economics & Law</option>
                    <option value="'Psychology'">Psychology</option>
                    <option value="'Public Health'">Public Health</option>
                    <option value="'Visual Arts'">Visual Arts</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                        <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" fill-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
            <input id="lol" class="block mt-5" type="submit" value="Submit"></p>
        </form>
        <script type="text/javascript">
            document.getElementById('s_dep').value = <?php echo js($_POST['department_name'] ?? null);?>;
        </script> <?php 
            if(isset($_POST['department_name'])){
                $dep_name = $_POST['department_name'];
                if($dep_name == "'All Departments'"){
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
                    order by course.course_id;';

                    $courses_statement = $db->prepare($query_courses);
                    $courses_statement->execute();
                    $courses = $courses_statement->fetchAll();
                    $courses_statement->closeCursor();
                }
                else{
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
                    and department.department_name = ? 
                    order by course.course_id;';
                    $courses_statement = $db->prepare($query_courses);
                    $courses_statement->execute([trim($dep_name, "'")]);
                    $courses = $courses_statement->fetchAll();
                    $courses_statement->closeCursor();
                }
            }
        ?> <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Master Schedule <?= e(term_label(term($db, 'registration'))) ?></span>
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
                        <th> Avaliable Seats </th>
                        <th> Add Class </th>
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
                        <td><?php echo seats_left($db, $course['crn'], $course['available_seats']); ?> </td>
                        <td>
                            <?php
                        if(seats_left($db, $course['crn'], $course['available_seats']) > 0){  ?>
                            <form class="inline" method="post" action="insert_class_student.php"><?= csrf_field() ?><input type="hidden" name="crn" value="<?php echo e($course['crn']); ?>"><input type="hidden" name="student_id" value="<?php echo e($student_id); ?>"><button type="submit" class="text-blue-600">Add Class</button></form>
                            <?php }else{
                                echo "No more avaiable seats";
                            }?>
                        </td>
                    </tr><?php endforeach; ?> </tbody>
            </table>
        </div>
<?php page_end(page_role() === 'Admin' ? ['Update Master Schedule' => 'update_master.php'] : ['Go Back to View Schedule' => 'add_course_student.php']);
