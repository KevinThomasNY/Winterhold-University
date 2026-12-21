<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
 

$query_courses = 'select student.student_id, user.first_name, user.last_name, student.student_type, major.major_name from user
inner join student on student.student_id = user.user_id
inner join student_major on student.student_id = student_major.student_id
inner join major on major.major_id = student_major.major_id
where user.user_type = "Student" and student.student_type = "Graduate";';
$courses_statement = $db->prepare($query_courses);
$courses_statement->execute();
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();

page_start('View Students', ['tables']);
?>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark: text-blue-800">All Students</span>
        <form class="m-8" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
            <div class="mt-4">
                <p class="text-white">Select Student Type:</p>
                <div class="mt-2">
                    <label class="inline-flex items-center">
                        <input   type="radio" class="form-radio" name="student_type" value="'Undergraduate'" <?php if (isset($_POST['student_type']) && $_POST['student_type'] == "'Undergraduate'") echo "checked";?>>
                        <span class="ml-2">Undergraduate</span>
                    </label>
                    <?php $donkey = "checked"; ?>
                    <label class="inline-flex items-center ml-6">
                        <input type="radio" class="form-radio" name="student_type" value="'Graduate'" <?php if (isset($_POST['student_type']) && $_POST['student_type'] == "'Graduate'") echo "checked"; ?>>
                        <span class="ml-2">Graduate</span>
                    </label>
                    <label class="inline-flex items-center ml-6">
                        <input type="radio" name="student_type" <?php if (isset($_POST['student_type']) && $_POST['student_type'] == 'both') echo "checked";?> value="both"><span class="ml-2">Both</span>
                    </label>
                </div>
            </div>
            <input class="block rounded-lg mt-5 text-2xl text-white bg-[#f8646c] px-9 py-2.5" type="submit" value="Submit"></p>
        </form>

        <?php
            if(isset($_POST['student_type'])){
                $student_type = $_POST['student_type'];
                if($student_type == "both"){
                    $query_courses = 'select student.student_id, user.first_name, user.last_name, student.student_type, major.major_name from user
                    inner join student on student.student_id = user.user_id
                    inner join student_major on student.student_id = student_major.student_id
                    inner join major on major.major_id = student_major.major_id
                    where user.user_type = "Student";';
                    $courses_statement = $db->prepare($query_courses);
                    $courses_statement->execute();
                    $courses = $courses_statement->fetchAll();
                    $courses_statement->closeCursor();
                }
                else if($student_type == "'Graduate'"){
                    $query_courses = 'select student.student_id, user.first_name, user.last_name, student.student_type, major.major_name from user
                    inner join student on student.student_id = user.user_id
                    inner join student_major on student.student_id = student_major.student_id
                    inner join major on major.major_id = student_major.major_id
                    where user.user_type = "Student" and student.student_type = ?;';
                    $courses_statement = $db->prepare($query_courses);
                    $courses_statement->execute([trim($student_type, "'")]);
                    $courses = $courses_statement->fetchAll();
                    $courses_statement->closeCursor();
                }
                else if($student_type == "'Undergraduate'"){
                    $query_courses = 'select student.student_id, user.first_name, user.last_name, student.student_type, major.major_name from user
                    inner join student on student.student_id = user.user_id
                    inner join student_major on student.student_id = student_major.student_id
                    inner join major on major.major_id = student_major.major_id
                    where user.user_type = "Student" and student.student_type = ?;';
                    $courses_statement = $db->prepare($query_courses);
                    $courses_statement->execute([trim($student_type, "'")]);
                    $courses = $courses_statement->fetchAll();
                    $courses_statement->closeCursor();
                }
            }
        ?>

        <div class="mx-8 my-4 flex flex-col">
            <table id="example">
                <thead>
                    <tr>
                        <th> Student ID </th>
                        <th> Name </th>
                        <th> Student Type </th>
                        <th> Major </th>
                        <th> Schedule </th>
                        <th> Info </th>
                        <th> Transcript </th>
                        <th> Change Majors/Minors</th>
                        <th> Degree Audit</th>
                    </tr>
                </thead>
                <tbody> <?php foreach ($courses as $course) : ?> <tr class="hover:bg-gray-50">
                        <td><?php echo e($course['student_id']); ?> </td>
                        <td><?php echo e($course['first_name']." ".$course['last_name']); ?> </td>
                        <td><?php echo e($course['student_type']); ?> </td>
                        <td><?php echo e($course['major_name']); ?> </td>
                        <td class="py-4 px-6 text-sm font-medium whitespace-nowrap ">
                            <form action="add_course_student.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?php echo e($course['first_name']) ?>" />
                                <input type="hidden" name="user_id" value="<?php echo e($course['student_id']) ?>" />
                                <input type="hidden" name="user_type" value="<?php echo e($course['student_type']) ?>" />
                                <input  type="submit" name="whatever" value="Schedule" id="schedule-button" />
                            </form>
                        </td>
                        <!-- Passing the data below using a hidden form, therefore, the values are not shown in the URL -->
                        <td class="py-4 px-6 text-sm font-medium whitespace-nowrap ">
                            <form action="view_info.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?php echo e($course['first_name']) ?>" />
                                <input type="hidden" name="user_id" value="<?php echo e($course['student_id']) ?>" />
                                <input type="hidden" name="user_type" value="<?php echo e($course['student_type']) ?>" />
                                <input  type="submit" name="whatever" value="View Info" id="hyperlink-style-button" />
                            </form>
                        </td>
                        <td class="py-4 px-6 text-sm font-medium whitespace-nowrap">
                            <form action="view_transcript.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?php echo e($course['first_name']) ?>" />
                                <input type="hidden" name="student_id" value="<?php echo e($course['student_id']) ?>" />
                                <input type="hidden" name="student_type" value="<?php echo e($course['student_type']) ?>" />
                                <input  type="submit" name="whatever" value="View Transcript" id="transcript-btn" />
                            </form>
                        </td>

                        <td class="py-4 px-6 text-sm font-medium whitespace-nowrap">
                            <?php if ($course['student_type'] == 'Undergraduate') : ?>
                                <a href="changemajorsminors.php?student_id=<?php echo urlencode($course['student_id']) ?>">Change</a>
                            <?php else: ?>
                                <a href="changemajors.php?student_id=<?php echo urlencode($course['student_id']) ?>">Change</a>
                            <?php endif;?>
                        </td>
                        
                        <td class="py-4 px-6 text-sm font-medium whitespace-nowrap">
                            <form action="view_degree_audit.php" method="post"><?= csrf_field() ?>
                                <input type="hidden" name="first_name" value="<?php echo e($course['first_name']) ?>" />
                                <input type="hidden" name="student_id" value="<?php echo e($course['student_id']) ?>" />
                                <input type="hidden" name="student_type" value="<?php echo e($course['student_type']) ?>" />
                                <input  type="submit" name="whatever" value="View Degree Audit" id="degree-btn" />
                            </form>
                        </td>
                    </tr><?php endforeach; ?> </tbody>
            </table>
        </div>
<?php page_end();
