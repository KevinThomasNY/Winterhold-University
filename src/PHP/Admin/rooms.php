<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
$building_id = input_id('id');
$table = Building::ROOM_TABLES[$building_id] ?? deny(Http::NOT_FOUND, 'This building does not exist.');
$rooms = db_all($db, "select room_number, num_seats from room inner join $table using (room_id) where building_id = ?", [$building_id]);

page_start('Building Rooms');
heading('Room Numbers');
data_table(['Room Number' => 'room_number', 'Number of Seats' => 'num_seats'], $rooms);
page_end();
