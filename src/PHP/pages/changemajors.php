<?php
// Change the major of a graduate student. Needs $student_id, $next and $heading.

$query_courses = 'select * from major inner join department on major.department_id = department.department_id;';
$courses_statement = $db->prepare($query_courses);
$courses_statement->execute();
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $major_id = $_POST['major_id'] ?? 0;
    $problems = $major_id ? change_major($db, $student_id, $major_id) : [];
    if ($problems) {
        deny(400, implode(' ', $problems));
    }
    header("Location: $next");
    exit;
}

page_start('Change Majors', ['alerts']);
?>
        <span class="mx-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark: text-blue-800"><?= e($heading) ?></span>
        <form class="m-8" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>"><?= csrf_field() ?>
            <input type="hidden" name="student_id" value="<?= e($student_id); ?>" />

            <!-- add a select box containing options -->
            <!-- for SELECT query -->
            <p class="text-white">Select The Major Button</p>

            <?php
            // major
            $query_major = 'select * from major where number_of_credits < 100';
            $major_statement = $db->prepare($query_major);
            $major_statement->execute();
            $majors = $major_statement->fetchAll();
            $major_statement->closeCursor();
            ?>
            <div class="relative inline-block w-100 text-gray-700 text-center" style="width:50%;margin:0 auto;text-align: center">
                <table width="100%">
                    <tr>
                        <td>
                            <select id="select_01" name="major_id" class=" w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                                <option value="0"> - Select Major - </option>
                                <?php foreach ($majors as $major) : ?>
                                    <option value="<?= e($major['major_id']);?>"><?= e($major['major_name']);?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>
            </div>
            <input class="block mt-5" type="submit" value="Submit"></p>
        </form>
<?php page_end();
