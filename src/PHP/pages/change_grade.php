<?php
// Change one student's grade in a class. Needs $crn_id and $back.

$first_name = $_POST['first_name'] ?? $_GET['first_name'] ?? '';
$student_id = $_POST['student_id'] ?? $_GET['student_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $grade = $_POST['grades'] ?? '';
    if (!isset(GRADE_POINTS[$grade])) {
        deny(400, 'That is not a valid grade.');
    }
    db_run($db, 'update student_history set grade = ? where student_id = ? and crn = ?', [$grade, $student_id, $crn_id]);
    show_result([], 'Grade Updated Successfully...', reset($back));
}

$query_courses = 'select * from student_history
inner join user on user.user_id = student_history.student_id
inner join student_major on student_major.student_id = student_history.student_id
inner join major on major.major_id = student_major.major_id
where student_history.crn = ? and student_history.student_id = ?;';
$courses_statement = $db->prepare($query_courses);
$courses_statement->execute([$crn_id, $student_id]);
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();

$grade = $courses[0]['grade'] ?? null;

page_start('Change Grade');
?>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Change <?php echo e($first_name."'s Grade (Warning GPA Not Updated until Gradding Deadline is over)"); ?></span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table id="myTable" class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student ID </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> First Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Last Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400">Current Grade In The Semester</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400">Update Grade</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400">Confrim Grade Update</th>
                                </tr>
                            </thead>  <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['student_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['first_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['last_name']) ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($grade) ?> 
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                    <form class="m-8" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
                                    <input type="hidden" name="student_id" value="<?= e($student_id); ?>" />
                                    <input type="hidden" name="crn_id" value="<?= e($crn_id); ?>" />
                                    <input type="hidden" name="first_name" value="<?= e($first_name); ?>" />
                                    <select required id="select" name="grades" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                                    <option disabled selected value> -- select an option -- </option>
                                    <option value="A">A</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B">B</option>
                                    <option value="B-">B-</option>
                                    <option value="C+">C+</option>
                                    <option value="C">C</option>
                                    <option value="C-">C-</option>
                                    <option value="D+">D+</option>
                                    <option value="D">D</option>
                                    <option value="D-">D-</option>
                                    <option value="F">F</option>
                                </select>
                                    </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                        <input class="block mt-5" type="submit" value="Submit"></p>
                                    </td>
                                    </form>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        </table>
<?php page_end($back);
