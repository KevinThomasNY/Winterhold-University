<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
page_start('Buildings');
heading(SCHOOL_NAME . "'s Buildings");
data_table([
    'Building ID' => 'building_id',
    'Building Name' => 'building_name',
    'Building Use' => 'building_used',
    'Building Rooms' => fn ($building) => link_to('View Rooms', 'rooms.php', ['id' => $building['building_id']], 'btn btn-primary', 'zoom'),
], db_all($db, 'select * from building'));
page_end();
