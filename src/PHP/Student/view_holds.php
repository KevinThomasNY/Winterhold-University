<?php
require __DIR__ . '/../auth.php';
require_role('Student');
 

//get variables from form in view_student.php
$student_id = $_SESSION['sess_user_id'];

$query_user = 'select user.user_id,user.first_name,user.last_name, student.student_type, hold.hold_type, student_hold.date_added from student_hold
inner join hold on hold.hold_id = student_hold.hold_id
inner join user on user.user_id = student_hold.student_id
inner join student on user.user_id = student.student_id
where user.user_id = ?;';
$user_statement = $db->prepare($query_user);
$user_statement->execute([$student_id]);
$users = $user_statement->fetchAll();
$user_statement->closeCursor();

page_start('Student Holds', ['alerts']);
?>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Student Hold</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>

                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student ID </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student Type </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Hold Type </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Date Hold Assigned </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($users as $user) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">


                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['user_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['first_name'] . " " . $user['last_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['student_type']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['hold_type']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($user['date_added']); ?> </td>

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
                    title: 'No Hold!',
                    text: "You do not have a hold on your account.",
                    icon: 'info',
                    type: "warning",
                    confirmButtonText: 'Ok',
                }).then(function() {
                    window.location = "student.php";
                });
            }
        </script>
<?php page_end();
