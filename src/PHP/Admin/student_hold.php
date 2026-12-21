<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$query_user = 'select user.user_id,user.first_name,user.last_name, student.student_type from user
inner join student on user.user_id = student.student_id
where  user_type = \'Student\' and student_status = \'Active\';';
$user_statement = $db->prepare($query_user);
$user_statement->execute();
$users = $user_statement->fetchAll();
$user_statement->closeCursor();

$query_student_hold = 'select user.user_id,user.first_name,user.last_name,hold.hold_type,student_hold.date_added from user 
inner join student_hold on student_hold.student_id = user.user_id
inner join hold on student_hold.hold_id = hold.hold_id
where user.user_type = \'Student\'';
$student_hold_statement = $db->prepare($query_student_hold);
$student_hold_statement->execute();
$student_holds = $student_hold_statement->fetchAll();
$student_hold_statement->closeCursor();

page_start('Student Holds', ['tables']);
?>
    <style>
        .btn_add_hold {
            padding: 5px 15px;
            text-decoration: none;
            color: #fff;
            background-color: #1E3A8A;
            text-align: center;
            letter-spacing: .5px;
            transition: background-color .2s ease-out;
            cursor: pointer;
        }
        .btn_remove_hold {
            padding: 10px;
            text-decoration: none;
            color: #fff;
            background-color: #F8646C;
            text-align: center;
            letter-spacing: .5px;
            transition: background-color .2s ease-out;
            cursor: pointer;
        }
    </style>
        <span class="m-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Add a Student Hold</span>
        <div class="mx-8 my-4 flex flex-col">
            <table id="example">
                <thead>
                    <tr>
                        <th> Student ID </th>
                        <th> Name </th>
                        <th> Student Type </th>
                        <th> Add</th>
                    </tr>
                </thead>
                <tbody> <?php foreach ($users as $user) : ?> <tr class="hover:bg-gray-50">
                        <td><?php echo e($user['user_id']); ?> </td>
                        <td><?php echo e($user['first_name'] . ' ' . $user['last_name']); ?> </td>
                        <td><?php echo e($user['student_type']) ?> </td>
                        <td>
                            <a href="./addHold.php?id=<?php echo urlencode($user['user_id']); ?>" class="btn_add_hold">Add Hold <svg class="inline h-5 w-5 text-white"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round">  <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />  <line x1="12" y1="8" x2="12" y2="16" />  <line x1="8" y1="12" x2="16" y2="12" /></svg></a>
                        </td>
                    </tr><?php endforeach; ?> </tbody>
            </table>
        </div>
        <span class="m-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Remove a Student Hold</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student ID </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Hold Type </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Date Added </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Remove Hold </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($student_holds as $student_hold) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($student_hold['user_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($student_hold['first_name'] . ' ' . $student_hold['last_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($student_hold['hold_type']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($student_hold['date_added']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                        <form class="inline" method="post" action="dropHold.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?php echo e($student_hold['user_id']); ?>"><input type="hidden" name="hold" value="<?php echo e($student_hold['hold_type']); ?>"><button type="submit" class="btn_remove_hold">Remove Hold <svg class="inline h-5 w-5 text-white"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round">  <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />  <line x1="8" y1="12" x2="16" y2="12" /></svg></button></form>
                                    </td>
                                </tr> <?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
<?php page_end();
