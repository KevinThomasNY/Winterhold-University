<?php
require __DIR__ . '/../auth.php';
require_role('Faculty');

$student_id = $_POST['student_id'] ?? $_GET['id'] ?? 0;
$crn_id = $_POST['crn_id'] ?? $_GET['crn'] ?? 0;
$first_name = $_POST['first_name'] ?? $_GET['first_name'] ?? '';
$date = date('m/d/Y');
require_own_class($db, $crn_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendance = $_POST['attendance'] ?? '';
    if (!in_array($attendance, ['Present', 'Absent'], true)) {
        deny(400, 'Attendance must be Present or Absent.');
    }
    if (!db_run($db, 'select 1 from student_history where student_id = ? and crn = ?', [$student_id, $crn_id])->fetchColumn()) {
        deny(400, 'This student is not in this class.');
    }
    $problems = attempt(
        $db,
        fn () => db_run($db, 'insert into attendance (student_id, crn, record, todays_date) values (?, ?, ?, ?)', [$student_id, $crn_id, $attendance, $date]),
        'You already assigned attendance for this student today.'
    );
    show_result($problems, 'Attendance Added Successfully...', 'faculty_schedule.php');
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
//Attendance Record
$query_record = 'select * from attendance
inner join user on user.user_id = attendance.student_id where crn = ? and student_id = ?';
$records_statement = $db->prepare($query_record);
$records_statement->execute([$crn_id, $student_id]);
$records = $records_statement->fetchAll();
$records_statement->closeCursor();

page_start('Attendance');
?>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Add <?php echo e($first_name."'s Attendance for ". $date); ?></span>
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
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400">Update Attendance For <?php echo e($date) ?></th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400">Click to Submit</th>
                                </tr>
                            </thead>  <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['student_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['first_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['last_name']) ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                    <form class="m-8" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
                                    <input type="hidden" name="student_id" value="<?= e($student_id); ?>" />
                                    <input type="hidden" name="crn_id" value="<?= e($crn_id); ?>" />
                                    <input type="hidden" name="first_name" value="<?= e($first_name); ?>" />
                                    <select required id="select" name="attendance" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                                    <option disabled selected value> -- select an option -- </option>
                                    <option value="Absent">Absent</option>
                                    <option value="Present">Present</option>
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
        <span class="m-10 block"></span>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Attendance Record</span>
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
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400">Date</th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400">Record</th>
                                </tr>
                            </thead>  <tbody> <?php foreach ($records as $record) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($record['student_id']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($record['first_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($record['last_name']) ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($record['todays_date']);?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($record['record']) ?> </td>

                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
<?php page_end(['Go Back to View Schedule' => 'faculty_schedule.php']);
