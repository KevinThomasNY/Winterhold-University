<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
show_result(delete_class($db, input_id('id')), 'Class Deleted Successfully...', 'home_master_schedule.php');
