<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
const CHOICES = ['type' => ['User type', [ALL, ...Role::ACCOUNTS]]];
$filters = list_filters(CHOICES);
[$where, $values] = name_search($filters['q']);
if ($filters['type'] !== ALL) {
    $where[] = 'user.user_type = ?';
    $values[] = $filters['type'];
}
$list = people_page($db, 'user.*, login.email', 'user inner join login on login.user_id = user.user_id', $where, $values, page_number());

page_start('View All Users');
heading('Users');
people_table($list, [
    'User ID' => 'user_id',
    'User Type' => 'user_type',
    'First Name' => 'first_name',
    'Last Name' => 'last_name',
    'Email' => 'email',
] + ADDRESS_COLUMNS + [
    'Edit Info' => fn ($user) => post_button('Edit', 'edit_info.php', ['user_id' => $user['user_id']]),
    'Delete User' => fn ($user) => $user['user_id'] === signed_in('user_id')
        ? 'You Cannot Delete Yourself'
        : link_to('Delete', 'drop_user.php', ['id' => $user['user_id']], 'link-red'),
], $filters, CHOICES);
page_end();
