<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
page_start('Master Schedule', ['tables']);
heading('Update ' . term_label(term($db, Term::REGISTRATION)) . ' Master Schedule');
sortable_table(class_columns() + [
    'Semester' => term_short_label(...),
    'Avaliable Seats' => fn ($class) => seats_left($db, $class['crn'], $class['available_seats']),
    'Edit Class' => fn ($class) => post_button('Edit', 'update_class.php', ['crn' => $class['crn']]),
    'Drop Course' => fn ($class) => post_button('Delete Class', 'drop_class.php', ['id' => $class['crn']], 'link-red'),
], class_list($db, registration_semester_id($db)));
page_end(['Add Class to Master Schedule' => 'add_class.php'] + BackTo::MASTER_SCHEDULE);
