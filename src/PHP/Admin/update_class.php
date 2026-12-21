<?php
require __DIR__ . '/../auth.php';
require_role('Admin');
?>
<!-- View the student address and edit info --> <?php 

$crn = $_POST['crn'] ?? 0;
$problems = null;
if (isset($_POST['faculty_id'])) {
    $problems = update_class($db, $crn, $_POST['faculty_id'], $_POST['time_slot_id'] ?? '', $_POST['room'] ?? '', $_POST['seats'] ?? 0);
}

//The below query is used to get all details from class section
$class = db_run($db, 'select class_section.*, first_name, last_name, ts_day.day_id, period_start, period_end from class_section
inner join user on user.user_id = class_section.faculty_id
inner join time_slot on time_slot.time_slot_id = class_section.time_slot_id
inner join ts_day on ts_day.time_slot_day = time_slot.day_id
inner join period on period.period_id = time_slot.period_id
where crn = ?;', [$crn])->fetch(PDO::FETCH_ASSOC);
if (!$class) {
    deny(404, 'This class does not exist.');
}
[
    'course_name' => $course_name, 'faculty_id' => $faculty_id, 'first_name' => $first_name, 'last_name' => $last_name,
    'time_slot_id' => $time_slot_id, 'day_id' => $day_id, 'period_start' => $period_start, 'period_end' => $period_end,
    'room_id' => $room_id, 'available_seats' => $available_seats,
] = $class;

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student Info</title>
    <link rel="shortcut icon" type="image/png" href="../../resources/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../../css/home.css">
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <style>
        /* Custom style */
        .header-right {
            width: calc(100% - 3.5rem);
        }

        .sidebar:hover {
            width: 16rem;
        }

        @media only screen and (min-width: 768px) {
            .header-right {
                width: calc(100% - 16rem);
            }
        }
    </style>
    <!-- Sidebar --> <?php include("./menu.php"); ?>
    <!-- ./Sidebar -->
    <div class="h-full ml-14 mt-14 mb-10 md:ml-64 ">
        <header class="header m-8">
            <nav class="navbar">
                <a href="../../home.html" class="nav-logo">Winterhold University</a>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="../../home.html" class="nav-link register">Home</a>
                    </li>
                </ul>
                <div class="hamburger">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </div>
            </nav>
        </header>
        <span class="m-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Update Class for <?php echo e($course_name); ?></span> <?php
            //Get all faculty
            $query_faculty = 'select distinct user.user_id, user.first_name, user.last_name, department.department_name, user.date_of_birth, user.address, user.city, user.state, user.zip  from user
            inner join faculty on faculty.faculty_id = user.user_id
            inner join department_faculty on department_faculty.faculty_id = faculty.faculty_id
            inner join department on department.department_id = department_faculty.department_id
            where faculty.faculty_id != ? and user_type = "Faculty" and f_rank != "Chair";';
            $faculty_statement = $db->prepare($query_faculty);
            $faculty_statement->execute([$faculty_id]);
            $facultys = $faculty_statement->fetchAll();
            $faculty_statement->closeCursor();
            ?> <form class="m-8" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
            <!-- Passing Hidden Inputs -->
            <input type="hidden" name="crn" value="<?= e($crn); ?>" />
            <!-- Faculty drop down -->
            <h2 class="mx-8 mt-5 text-white">Change Professor:</h2>
            <div class="mx-8 relative inline-block w-100 text-gray-700">
                <select required id="select" name="faculty_id" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                    <option value="<?php echo e($faculty_id) ?>"> <?php echo e($first_name . " " . $last_name . " (Current Professor)"); ?> </option> <?php foreach ($facultys as $faculty) : ?> <option value="<?= e($faculty['user_id']);?>"><?= e($faculty['first_name'] . " " . $faculty['last_name']. " (Department: " . $faculty['department_name'].")");?></option> <?php endforeach; ?>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                        <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" fill-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
            <!-- Select time_slot --> <?php 
            $query_ts = 'select * from time_slot
            inner join ts_day on time_slot.day_id = ts_day.time_slot_day
            inner join day on ts_day.day_id = day.day_id
            inner join period on period.period_id = time_slot.period_id
            where time_slot_id != ? order by ts_day.day_id ;';
            $ts_statement = $db->prepare($query_ts);
            $ts_statement->execute([$time_slot_id]);
            $tss = $ts_statement->fetchAll();
            $ts_statement->closeCursor();
            ?> <h2 class="mx-8 mt-5 text-white">Change Time/Day:</h2>
            <div class="mx-8 relative inline-block w-100 text-gray-700">
                <select required id="select" name="time_slot_id" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                    <option value="<?php echo e($time_slot_id) ?>"> <?php echo e($day_id." ".$period_start."-".$period_end . " (Current Time/Day)"); ?> </option> <?php foreach ($tss as $ts) : ?> <option value="<?= e($ts['time_slot_id']);?>"><?= e($ts['day_id'] . "  " . $ts['period_start']."-". $ts['period_end']);?></option> <?php endforeach; ?>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                        <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" fill-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
            <!-- Select room/building -->
            <h2 class="mx-8 mt-5 text-white">Change Building/Room:</h2> <?php
                    $query_build = 'select * from building
                    inner join room on room.building_id = building.building_id
                    where building.building_id = 1 or building.building_id = 2;';
                    $build_statement = $db->prepare($query_build);
                    $build_statement->execute();
                    $builds = $build_statement->fetchAll();
                    $build_statement->closeCursor();
                    ?> <div class="mx-8 relative inline-block w-100 text-gray-700">
                <select required id="select" name="room" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                    <option value="<?php echo e($room_id) ?>"><?php echo e($room_id ." (Current Building/Room)") ?> </option> <?php foreach ($builds as $build) : ?> <option value="<?= e($build['room_id']);?>"><?= e($build['building_used'] . "  " . $build['room_number']) ?></option> <?php endforeach; ?>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                        <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" fill-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
            <!-- Select seat amount -->
            <h2 class="mx-8 mt-5 text-white">Change Class Size (<?= $available_seats - seats_left($db, $crn, $available_seats) ?> enrolled):</h2>
            <input type="number" value="<?php echo e($available_seats) ?>" name="seats" class=" mx-8 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-30 p-2.5" min="1" max="30" required>
            <!-- Submit Button -->
            <input class=" mx-8 block mt-5" type="submit" value="Update"></p>
        </form>
        <?php if ($problems) : foreach ($problems as $problem) : ?>
        <h2 class="mx-8 mt-5 text-white"><?= e($problem) ?></h2>
        <?php endforeach; ?>
        <h2 class="mx-8 mt-5 text-white"><span class="text-red-500">Class was not updated!</span></h2>
        <?php elseif ($problems === []) : ?>
        <h2 class="mx-8 mt-5 text-white"><span class="text-green-500">Class Updated!</span></h2>
        <?php endif; ?>
        <footer class=" p-4 bg-white rounded-lg shadow md:flex md:items-center md:justify-between md:p-6 dark:bg-gray-800">
            <span class="text-sm text-gray-500 sm:text-center dark:text-gray-400">© 2022 <a href="../../home.html" class="hover:underline">Winterhold University</a>. All Rights Reserved. </span>
            <ul class="flex flex-wrap items-center mt-3 text-sm text-gray-500 dark:text-gray-400 sm:mt-0">
                <li>
                    <button type="button" class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 mr-2 mb-2 dark:bg-blue-600 dark:hover:bg-blue-700 focus:outline-none dark:focus:ring-blue-800"><a href="home_master_schedule.php">Go Back to View Master Schedule<svg class="inline h-5 w-5 text-white" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" />
                                <path d="M9 11l-4 4l4 4m-4 -4h11a4 4 0 0 0 0 -8h-1" />
                            </svg> </a></button>
                </li>
            </ul>
        </footer>
    </div>
    <script src="../../JavaScript/hamburger_menu.js"></script>
</body>

</html>