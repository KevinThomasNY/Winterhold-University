<?php
// Minors, filtered by department.
page_start('Minors');
department_filter($db);
heading('Minors');
data_table(['Minor Name' => 'minor_name', 'Department Name' => 'department_name'], minor_list($db, chosen_department()));
page_end();
