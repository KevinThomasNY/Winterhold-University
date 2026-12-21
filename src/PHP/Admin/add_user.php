<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$majors = db_all($db, 'select * from major order by number_of_credits desc, major_name');
$major_options = array_map(fn ($major) => "{$major['major_name']} (" . major_level($major) . ')', array_column($majors, null, 'major_id'));
$departments = db_all($db, 'select department_id, department_name from department order by department_name');
$placeholder = 'Select Here';

page_start('Add User');
heading('Add User');
form_start([], 'user_validation.php');
select_field('user_type', 'Select User Type:', same_labels(Role::ACCOUNTS), null, $placeholder);
// Fields that depend on the user type
?>
            <div data-for="<?= Role::STUDENT ?>">
                <?php select_field('major_id', 'Major:', $major_options, null, $placeholder) ?>

            </div>
            <div data-for="<?= Role::FACULTY ?>">
                <?php select_field('department_id', 'Department:', array_column($departments, 'department_name', 'department_id'), null, $placeholder) ?>

            </div>
            <div class="mb-10" data-for="<?= Role::STUDENT . ' ' . Role::FACULTY ?>">
                <?php select_field('status', 'Status:', same_labels(Load::ALL)) ?>

            </div>
            <script src="/JavaScript/add_user.js"></script>
<?php
line_field('email', 'Email address', ['type' => 'email']);
line_field('password', 'Password');
user_fields();
form_end();
page_end();
