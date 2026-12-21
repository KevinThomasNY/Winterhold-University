<?php
// Classes open for registration. Needs $student_id.
$student = find_student($db, $student_id);

page_start("Add Class to Student's Schedule", ['tables']);
?>
        <h1 class="mx-8 mt-3 text-2xl text-white">Here you can add a class to <?= e(full_name($student) . "'s Schedule") ?></h1>
<?php
form_start(['student_id' => $student_id]);
department_field($db);
form_end();
heading('Master Schedule ' . term_label(term($db, Term::REGISTRATION)));
sortable_table(class_columns() + [
    'Avaliable Seats' => fn ($class) => seats_left($db, $class['crn'], $class['available_seats']),
    'Add Class' => fn ($class) => seats_left($db, $class['crn'], $class['available_seats'])
        ? post_button('Add Class', 'insert_class_student.php', ['crn' => $class['crn'], 'student_id' => $student_id])
        : 'No more avaiable seats',
], class_list($db, registration_semester_id($db), chosen_department()));
page_end(page_role() === Role::ADMIN ? BackTo::UPDATE_SCHEDULE : BackTo::STUDENT_SCHEDULE);
