<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
 
$course_id = $_GET['id'];

$query_courses = 'select * from prerequite
inner join course on course.course_id = prerequite.prereq_id
inner join department on department.department_id = course.department_id
where prerequite.course_id = ?;';

$courses_statement = $db->prepare($query_courses);
$courses_statement->execute([$course_id]);
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();

$query_prereq = 'select course.course_id, course.course_credits, course.course_name, department.department_name
from course
inner join department on course.department_id = department.department_id
where SUBSTR(course_id,-4) < RIGHT(?,4)  and not course_id in
(select course.course_id from prerequite
inner join course on course.course_id = prerequite.prereq_id
inner join department on department.department_id = course.department_id
where prerequite.course_id = ?)
order by department.department_name;';

$prereq_statement = $db->prepare($query_prereq);
$prereq_statement->execute([$course_id, $course_id]);
$prereqs = $prereq_statement->fetchAll();
$prereq_statement->closeCursor();

page_start('Edit Prerequisites', ['alerts']);
?>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"> <?php 
            echo e('Prerequisites for '.$course_id.':');
            ?> </span>
        <div class="mx-8 flex flex-col">
            <div class="my-8 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course id </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Credits </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Department </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Minimum Grade </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Delete Prerequisites </th>
                                </tr>
                            </thead> <?php $pre ?> <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php $pre = $course['prereq_id']; echo e($course['prereq_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['course_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['course_credits']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['department_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['minimum_grade']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><form class="inline" method="post" action="drop_prereq.php"><?= csrf_field() ?><input type="hidden" name="prereq_id" value="<?php echo e($course['course_id']) ?>"><input type="hidden" name="course_id" value="<?php echo e($course_id) ?>"><button type="submit" class="font-medium text-red-600  hover:underline">Delete Prerequisite</button></form> </td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
 <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Course Catalog</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course # </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Course Credits </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Department </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Add Prerequisites</th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($prereqs as $prereq) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($prereq['course_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($prereq['course_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($prereq['course_credits']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($prereq['department_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><form class="inline" method="post" action="add_prereq.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?php echo e($prereq['course_id']) ?>"><input type="hidden" name="course_id" value="<?php echo e($course_id) ?>"><button type="submit" class="font-medium text-green-600  hover:underline">Add</button></form> </td>

                                </tr><?php endforeach;?> </tbody>

                        </table>
                    </div>
                </div>
            </div>
        </div>
<?php page_end(['Go Back To Course Catalog' => 'home_course_catolog.php']);
