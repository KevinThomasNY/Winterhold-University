<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
 

$user_id = $_POST['user_id'];
$first_name = $_POST['first_name'];
$last_name = $_POST['last_name'];
$department_name = $_POST['department_name'];
$number_of_students = $_POST['number_of_students'];

$query_courses = 'select advisor.student_id, user.first_name, user.last_name, major.major_name, student.student_type, advisor.date_of_assignment from advisor
inner join user on user.user_id = advisor.student_id
inner join student_major on student_major.student_id = advisor.student_id
inner join major on major.major_id = student_major.major_id
inner join student on advisor.student_id = student.student_id
where faculty_id = ?;';
$courses_statement = $db->prepare($query_courses);
$courses_statement->execute([$user_id]);
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();

$query_add_student = 'select undergraduate_student.student_id, user.first_name, user.last_name, major.major_name, student.student_type
from undergraduate_student 
inner join department on department.department_id = undergraduate_student.department_id
inner join user on user.user_id = undergraduate_student.student_id
inner join student_major on undergraduate_student.student_id = student_major.student_id
inner join major on student_major.major_id = major.major_id
inner join student on student.student_id = undergraduate_student.student_id
where not undergraduate_student.student_id in(select advisor.student_id from advisor
inner join user on user.user_id = advisor.student_id
inner join student_major on student_major.student_id = advisor.student_id
inner join major on major.major_id = student_major.major_id
inner join student on advisor.student_id = student.student_id
where faculty_id = ?) and student.student_status = "Active" and department.department_name = ? 
UNION
select graduate_student.student_id, user.first_name, user.last_name, major.major_name, student.student_type
from graduate_student
inner join department on department.department_id = graduate_student.department_id
inner join user on user.user_id = graduate_student.student_id
inner join student_major on graduate_student.student_id = student_major.student_id
inner join major on student_major.major_id = major.major_id
inner join student on student.student_id = graduate_student.student_id
where not graduate_student.student_id in(select advisor.student_id from advisor
inner join user on user.user_id = advisor.student_id
inner join student_major on student_major.student_id = advisor.student_id
inner join major on major.major_id = student_major.major_id
inner join student on advisor.student_id = student.student_id
where faculty_id = ?) and student.student_status = "Active" and department.department_name = ?;';
$add_student_statement = $db->prepare($query_add_student);
$add_student_statement->execute([$user_id, $department_name, $user_id, $department_name]);
$add_students = $add_student_statement->fetchAll();
$add_student_statement->closeCursor();

page_start('Advisor\'s Students', ['tables']);
?>
    <style>
        .btn_add_student {
            padding: 5px 15px;
            text-decoration: none;
            color: #fff;
            background-color: #1E3A8A;
            text-align: center;
            letter-spacing: .5px;
            transition: background-color .2s ease-out;
            cursor: pointer;
        }
        .btn_remove_student {
            padding: 5px 15px;
            text-decoration: none;
            color: #fff;
            background-color: #F8646C;
            text-align: center;
            letter-spacing: .5px;
            transition: background-color .2s ease-out;
            cursor: pointer;
        }
    </style>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"><?php echo e($first_name . " " . $last_name . " is Advising " . $number_of_students . " Students"); ?></span>
        <div class="mb-8 mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student ID </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> First Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Last Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Major Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student Type </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Date of Assignment </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Remove Student </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['student_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['first_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['last_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['major_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['student_type']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['date_of_assignment']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-red-500 whitespace-nowrap "><form class="inline" method="post" action="advisor_drop_student.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?php echo e($course['student_id']); ?>"><input type="hidden" name="faculty_id" value="<?php echo e($user_id); ?>"><button type="submit" class="btn_remove_student">Remove <svg class="inline h-5 w-5 text-white"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round">  <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />  <line x1="8" y1="12" x2="16" y2="12" /></svg></button></form></td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <span class="ml-8  bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"><?php echo e("Select a Student from Department: $department_name to add to $first_name $last_name's Advising List"); ?></span>
        <div class="mx-8 my-4 flex flex-col">
            <table id="example">
                <thead>
                    <tr>
                        <th> Student ID </th>
                        <th> First Name </th>
                        <th> Last Name </th>
                        <th> Student Type </th>
                        <th> Major </th>
                        <th> Add Student </th>
                    </tr>
                </thead>
                <tbody> <?php foreach ($add_students as $add_student) : ?> <tr class="hover:bg-gray-50">
                        <td><?php echo e($add_student['student_id']); ?></td>
                        <td><?php echo e($add_student['first_name']); ?></td>
                        <td><?php echo e($add_student['last_name']); ?></td>
                        <td><?php echo e($add_student['student_type']); ?></td>
                        <td><?php echo e($add_student['major_name']); ?></td>
                        <td>
                            <form class="inline" method="post" action="advisor_add_student.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?php echo e($add_student['student_id']); ?>"><input type="hidden" name="faculty_id" value="<?php echo e($user_id); ?>"><button type="submit" class="btn_add_student">Add Student <svg class="inline h-5 w-5 text-white"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round">  <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />  <line x1="12" y1="8" x2="12" y2="16" />  <line x1="8" y1="12" x2="16" y2="12" /></svg></button></form>
                        </td>
                    </tr><?php endforeach; ?> </tbody>
            </table>
        </div>
<?php page_end();
