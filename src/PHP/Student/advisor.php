<?php
require __DIR__ . '/../auth.php';
require_role('Student');
 

//get variables from form in view_student.php
$student_id = $_SESSION['sess_user_id'];

$query_user = 'select user.first_name, user.last_name, advisor.date_of_assignment, department.department_name  from advisor
inner join user on user.user_id = advisor.faculty_id
inner join department_faculty on department_faculty.faculty_id = advisor.faculty_id
inner join department on department.department_id = department_faculty.department_id
where advisor.student_id = ?;';
$user_statement = $db->prepare($query_user);
$user_statement->execute([$student_id]);
$users = $user_statement->fetchAll();
$user_statement->closeCursor();

page_start('Advisor');
?>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Advisor</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>

                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Advisor's Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Date Assigned </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Advisor's Department: </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($users as $user) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['first_name'] . " " . $user['last_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['date_of_assignment']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['department_name']); ?> </td>

                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
<?php page_end();
