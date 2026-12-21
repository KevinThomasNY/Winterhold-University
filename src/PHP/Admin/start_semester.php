<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
require_post();
show_result(start_next_semester($db), 'The next semester has started.', 'semester.php');
