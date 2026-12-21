<?php
require __DIR__ . '/../auth.php';
require_role('Faculty');
 

//get variables from form in view_student.php
$faculty_id = $_SESSION['sess_user_id'];

$query_user = 'select advisor.student_id, user.first_name, user.last_name, major.major_name, advisor.date_of_assignment from advisor
inner join user on user.user_id = advisor.student_id
inner join student_major on student_major.student_id = advisor.student_id
inner join major on major.major_id = student_major.major_id
where advisor.faculty_id = ?;';
$user_statement = $db->prepare($query_user);
$user_statement->execute([$faculty_id]);
$users = $user_statement->fetchAll();
$user_statement->closeCursor();

page_start('Advising', ['alerts']);
?>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Advising List</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>

                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student ID </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Major </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Date Student Joined Advising List</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> View Degree Audit</th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($users as $user) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['student_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['first_name'] . " " . $user['last_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['major_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['date_of_assignment']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><a class="font-medium text-green-600  hover:underline" href="view_degree_audit.php?id=<?php echo urlencode($user['student_id']) ?>&first_name=<?php echo urlencode($user['first_name']) ?>">Degree Audit</a> </td>

                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <script type="text/javascript">
            let x = document.getElementById("myTable").rows.length;
            if (x == 1) {
                Swal.fire({
                    title: 'Warning!',
                    text: "You are not an Advisor.",
                    icon: 'info',
                    type: "warning",
                    confirmButtonText: 'Ok',
                }).then(function() {
                    window.location = "faculty.php";
                });
            }
        </script>
<?php page_end();
