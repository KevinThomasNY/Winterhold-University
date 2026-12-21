<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
 

$query_courses = 'select user.user_id, user.first_name, user.last_name, user.date_of_birth, user.address, user.city, user.state, user.zip, user.user_type, login.email from user inner join login on login.user_id = user.user_id where user.user_type = "Student";';
$courses_statement = $db->prepare($query_courses);
$courses_statement->execute();
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();

page_start('View All Users', ['form']);
?>
    <style>
        .btn_delete {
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
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800"><?php 
            if(!isset($_POST['user_type'])){ 
               echo 'Viewing All Students' ?> <?php } else { 
                switch($_POST['user_type']){
                   case "'Student'":
                        echo 'Viewing All Students';
                        break;
                   case "'Faculty'":
                        echo 'Viewing All Faculty';
                        break;
                   case "'Admin'":
                        echo 'Viewing All Administrators';
                        break;
                   case "'Researcher'":
                        echo 'Viewing All Researchers';
                        break;
                   case "'All Users'":
                        echo 'Viewing All Users';
                        break;
               }
           } ?></span>
        <div class="mx-8 flex flex-col">
            <form class="my-4" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
                <!-- add a select box containing options -->
                <!-- for SELECT query -->
                <h2 class="text-white">Select User Type:</h2>
                <div class="relative inline-block w-100 text-gray-700">
                    <select id="select" name="user_type" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                        <option value="'Student'">Students</option>
                        <option value="'Faculty'">Faculty</option>
                        <option value="'Admin'">Admin</option>
                        <option value="'Researcher'">Researcher</option>
                        <option value="'All Users'">All Users</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                            <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" fill-rule="evenodd"></path>
                        </svg>
                    </div>
                </div>
                <input class="block cursor-pointer rounded-lg mt-5 text-lg text-white bg-[#f8646c] px-9 py-2.5" type="submit" value="Submit"></p>
            </form>
            <script type="text/javascript">
                document.getElementById('select').value = <?php echo js($_POST['user_type'] ?? null);?>;
            </script> <?php 
                if(isset($_POST['user_type'])){
                    $user_type = $_POST['user_type'];

                    if($user_type == "'All Users'"){
                        $query_courses = 'select user.user_id, user.first_name, user.last_name, user.date_of_birth, user.address, user.city, user.state, user.zip, user.user_type, login.email from user inner join login on login.user_id = user.user_id order by user.user_id';
                        $courses_statement = $db->prepare($query_courses);
                        $courses_statement->execute();
                        $courses = $courses_statement->fetchAll();
                        $courses_statement->closeCursor();
                    }
                    else {
                    $query_courses = 'select user.user_id, user.first_name, user.last_name, user.date_of_birth, user.address, user.city, user.state, user.zip, user.user_type, login.email from user inner join login on login.user_id = user.user_id where user.user_type = ? order by user.user_id';
                    $courses_statement = $db->prepare($query_courses);
                    $courses_statement->execute([trim($user_type, "'")]);
                    $courses = $courses_statement->fetchAll();
                    $courses_statement->closeCursor();
                    }
                }
          ?> <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase">User ID</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase">User Type</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> First Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Last Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Email </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> DOB </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Address </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> City </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> State </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Zip Code </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Edit Info </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase"> Delete User </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['user_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['user_type']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['first_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['last_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['email']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['date_of_birth']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['address']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['city']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['state']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap"><?php echo e($course['zip']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap">
                                        <form action="edit_info.php" method="post"><?= csrf_field() ?>
                                            <input type="hidden" name="email" value="<?php echo e($course['email']) ?>" />
                                            <input type="hidden" name="user_id" value="<?php echo e($course['user_id']) ?>" />
                                            <input type="hidden" name="first_name" value="<?php echo e($course['first_name']) ?>" />
                                            <input type="hidden" name="last_name" value="<?php echo e($course['last_name']) ?>" />
                                            <input type="hidden" name="date_of_birth" value="<?php echo e($course['date_of_birth']) ?>" />
                                            <input type="hidden" name="address" value="<?php echo e($course['address']) ?>" />
                                            <input type="hidden" name="city" value="<?php echo e($course['city']) ?>" />
                                            <input type="hidden" name="state" value="<?php echo e($course['state']) ?>" />
                                            <input type="hidden" name="zip" value="<?php echo e($course['zip']) ?>" />
                                            <input type="submit" name="whatever" value="Edit" id="hyperlink-style-button" />
                                        </form>
                                    </td> <?php if($_SESSION['sess_user_id'] != $course['user_id']){ ?> <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"> <a href="drop_user.php?id=<?php echo urlencode($course['user_id']); ?>" class="btn_delete">Delete User <svg class="inline h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 4H8l-7 8 7 8h13a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z" />
                                                <line x1="18" y1="9" x2="12" y2="15" />
                                                <line x1="12" y1="9" x2="18" y2="15" />
                                            </svg></a>
                                    </td> <?php }
                                else {?> <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white">You Cannot Delete Yourself</td> <?php } ?>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
<?php page_end();
