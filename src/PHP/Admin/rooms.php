<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$building_id = trim($_GET['id']);

if($building_id == 1){
    $query_courses = 'select room.room_number, lab.num_seats from building
    inner join room on room.building_id = building.building_id
    inner join lab on lab.room_id = room.room_id
    where building.building_id = 1;';
    $courses_statement = $db->prepare($query_courses);
    $courses_statement->execute();
    $courses = $courses_statement->fetchAll();
    $courses_statement->closeCursor();
} else if ($building_id == 2){
    $query_courses = 'select room.room_number, lecture.num_seats from building
    inner join room on room.building_id = building.building_id
    inner join lecture on lecture.room_id = room.room_id
    where building.building_id = 2;';
    $courses_statement = $db->prepare($query_courses);
    $courses_statement->execute();
    $courses = $courses_statement->fetchAll();
    $courses_statement->closeCursor();
} else if ($building_id == 3){
    $query_courses = 'select room.room_number, office.num_seats from building
    inner join room on room.building_id = building.building_id
    inner join office on office.room_id = room.room_id
    where building.building_id = 3;';
    $courses_statement = $db->prepare($query_courses);
    $courses_statement->execute();
    $courses = $courses_statement->fetchAll();
    $courses_statement->closeCursor();
}

page_start('Building Rooms');
?>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Room Numbers</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Room Number </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Number of Seats </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">


                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['room_number']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['num_seats']); ?> </td>

                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        </table>
<?php page_end();
