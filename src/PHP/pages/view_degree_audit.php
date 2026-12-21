<?php
// Degree audit: GPA, courses taken, in progress and still required. Needs $student_id and $back.

$query_courses = 'select * from student_history
inner join student_major on student_history.student_id = student_major.student_id
inner join major on major.major_id = student_major.major_id
inner join semester on semester.semester_id = student_history.semester_id
inner join course on course.course_id = student_history.course_id
where student_history.semester_id in (select semester_id from semester where term_status is null) and student_history.student_id = ?
order by semester.semester_year, semester.semester_id desc, student_history.course_id;';

$courses_statement = $db->prepare($query_courses);
$courses_statement->execute([$student_id]);
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();

//The below query is used to in the student information section
$result = db_run($db, 'select user.first_name, user.last_name, major.major_name, major.major_id, department.department_name, major.number_of_credits from user
inner join student on student.student_id = user.user_id
inner join student_major on  student_major.student_id = student.student_id
inner join major on major.major_id = student_major.major_id
inner join department on major.department_id = department.department_id
where user.user_id = ?;', [$student_id]);

while ($rows = $result->fetch()){
$first = $rows['first_name'];
$last_name = $rows['last_name'];
$major_name = $rows['major_name'];
$major_id = $rows['major_id'];
$number_of_credits = $rows['number_of_credits'];
$department_name = $rows['department_name'];
}
if (!isset($first)) {
    deny(404, 'Student not found.');
}
//GPA, completed credits and best grades
$record = academic_record($db, $student_id);

//sum of required courses credits Major
$result3 = db_run($db, 'select SUM(course_credits) from major_requirements
inner join course on major_requirements.course_id = course.course_id
where major_id = ?;', [$major_id]);

while ($rows3 = $result3->fetch()){
$requiredCourseSum = $rows3['SUM(course_credits)'];
}

//Below is the current courses_statement
$query_courses2 = 'select * from student_history
inner join student_major on student_history.student_id = student_major.student_id
inner join major on major.major_id = student_major.major_id
inner join semester on semester.semester_id = student_history.semester_id
inner join course on course.course_id = student_history.course_id
where student_history.semester_id = (select semester_id from semester where term_status = "current") and student_history.student_id = ?;';

$courses_statement2 = $db->prepare($query_courses2);
$courses_statement2->execute([$student_id]);
$courses2 = $courses_statement2->fetchAll();
$courses_statement2->closeCursor();
//Below is the major requirements query
$query_courses3 = 'select * from major_requirements
inner join course on major_requirements.course_id = course.course_id
where major_id = ?;';

$courses_statement3 = $db->prepare($query_courses3);
$courses_statement3->execute([$major_id]);
$courses3 = $courses_statement3->fetchAll();
$courses_statement3->closeCursor();

//get all in porgress courses student taking
$inprogressCoursesArray = array();
$result6 = db_run($db, 'select course_id from student_history
inner join semester on semester.semester_id = student_history.semester_id
where student_history.semester_id = (select semester_id from semester where term_status = "current") and student_history.student_id = ?;', [$student_id]);

while ($rows6 = $result6->fetch()){
$inprogressCoursesArray[] = $rows6['course_id'];
}
//Get Minor Information
$minor_query_info = $db->prepare('select * from student_minor
inner join minor on student_minor.minor_id = minor.minor_id where student_id = ?;');
$minor_query_info->execute([$student_id]);
$count_minor = $minor_query_info->rowCount();
$minor_id = null;
$minor_name = null;
if($count_minor > 0){
    while ($rows = $minor_query_info->fetch()){
        $minor_id = $rows['minor_id'];
        $minor_name = $rows['minor_name'];
    }
}
//Below is the minor requirements query
if($minor_id != null){
    $query_minor_requirements = 'select * from minor_requirements
    inner join course on minor_requirements.course_id = course.course_id
    where minor_id = ?;';

    $minors_statement = $db->prepare($query_minor_requirements);
    $minors_statement->execute([$minor_id]);
    $minors = $minors_statement->fetchAll();
    $minors_statement->closeCursor();
    //sum of required courses credits Minor
    $minor_total_credits = db_run($db, 'select SUM(course_credits) from minor_requirements
    inner join course on minor_requirements.course_id = course.course_id
    where minor_id = ?;', [$minor_id]);

    while ($rows = $minor_total_credits->fetch()){
    $requiredCourseSumMinor = $rows['SUM(course_credits)'];
    }
}

page_start('Degree Audit', ['alerts']);
?>
        <div class="m-8 relative overflow-x-auto shadow-md sm:rounded-lg">
            <div class="py-.5 bg-white hover:bg-gray-100">
                <h1 class="px-5 py-3 text-xl text-black">Student Information</h1>
                <p class="px-5 py-1 text-base text-gray-600">Student Name:  <?php echo e($first . " " . $last_name); ?> </p>
                <p class="px-5 py-1 text-base text-gray-600">Student ID: <?php echo e($student_id); ?></p>
                <p class="px-5 py-1 text-base text-gray-600">Major: <?php echo e($major_name); ?></p>
                <p class="px-5 py-1 text-base text-gray-600">Department: <?php echo e($department_name); ?></p>
                <p class="px-5 py-1 text-base text-green-600">GPA: <?php echo number_format($record['gpa'], 2, '.', ''); ?></p>
                <p class="px-5 py-1 text-base text-gray-600">Current Completed Credits: <?php echo e($record['credits']); ?></p>
                <p class="px-5 py-1 text-base text-gray-600">Credits Needed For The Degree: <?php echo e($number_of_credits); ?></p>
                <p class="px-5 py-1 text-base text-gray-600">Major Total Required Credits: <?php echo e($requiredCourseSum); ?></p>
                <p class="px-5 py-1 text-base text-gray-600"><?php if($minor_id == null){echo "No Minor";}else{echo e("Minor: ".$minor_name);} ?></p>
                <p class="px-5 py-1 text-base text-gray-600"><?php if($minor_id == null){echo "";}else{echo e("Minor Total Credits: ".$requiredCourseSumMinor);} ?></p>
            </div>
        </div>
        
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"><?php echo e($first."'s Transcript"); ?></span>
        <div class="mx-8 mb-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> CRN </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course # </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Grade</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Credits</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Semester</th>
                                </tr>
                            </thead> <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['crn']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['course_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['course_id']) ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['grade']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['course_credits']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php
                                    $str = $course['semester_name'];
                                    echo e(substr($str, 0, strlen($str) - 2). ' '. substr($str,strlen($str)-2));
                                    ?> </td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"><?php echo e("Current Courses ". $first." is Taking"); ?></span>
        <div class="mx-8 mb-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> CRN </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course # </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Semester</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Grade So Far In Course (GPA Not Calculated until gradding deadline)</th>
 
                                </tr>
                            </thead>
                           
                            <tbody> <?php foreach ($courses2 as $course2) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course2['crn']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course2['course_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course2['course_id']) ?>  </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php
                                    $str = $course2['semester_name'];
                                    echo e(substr($str, 0, strlen($str) - 2). ' '. substr($str,strlen($str)-2));
                                    ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course2['grade']) ?>  </td>
                                    
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- Major Requirements table -->
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"><?php echo e("Courses Requirements for $major_name"); ?></span>
                <div class="mx-8 mb-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course # </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Credits </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Min Grade </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Completed </th>
 

                                </tr>
                            </thead>
                           
                            <tbody> <?php foreach ($courses3 as $course3) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course3['course_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course3['course_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course3['course_credits']) ?>  </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course3['min_grade']) ?>  </td>
                                    <td class="py-4 px-6 text-sm font-medium text-blue-900 whitespace-nowrap dark:text-white"><?php if(meets_grade($record['grades'][$course3['course_id']] ?? null, $course3['min_grade'])){
                                        ?><svg class="h-8 w-8 text-green-500"  width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">  <path stroke="none" d="M0 0h24v24H0z"/>  <path d="M5 12l5 5l10 -10" /></svg> <?php
                                    } else if(in_array($course3['course_id'], $inprogressCoursesArray)){
                                            echo "In-progress";
                                    }?>  </td>
                                    
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- Minor Requirements table -->
        <?php if($minor_id != null){ ?>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"><?php echo e("Courses Requirements for $minor_name"); ?></span>
                <div class="mx-8 mb-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course # </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Credits </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Min Grade </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Completed </th>
 

                                </tr>
                            </thead>
                           
                            <tbody> <?php foreach ($minors as $minor) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($minor['course_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($minor['course_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($minor['course_credits']) ?>  </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($minor['min_grade']) ?>  </td>
                                    <td class="py-4 px-6 text-sm font-medium text-blue-900 whitespace-nowrap dark:text-white"><?php if(meets_grade($record['grades'][$minor['course_id']] ?? null, $minor['min_grade'])){
                                        ?><svg class="h-8 w-8 text-green-500"  width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">  <path stroke="none" d="M0 0h24v24H0z"/>  <path d="M5 12l5 5l10 -10" /></svg> <?php
                                    } else if(in_array($minor['course_id'], $inprogressCoursesArray)){
                                            echo "In-progress";
                                    }?>  </td>
                                    
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>
<?php page_end($back);
