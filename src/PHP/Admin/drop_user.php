<?php
require __DIR__ . '/../auth.php';
require_role(Role::ADMIN);
// Asks first. "Yes" posts to drop_user_confrim.php, "Cancel" goes back to the list.
page_head('Drop User', ['alerts'], false);
?>
<body>
    <form id="delete-user" method="post" action="drop_user_confrim.php"><?= csrf_field() . hidden_fields(['id' => input_id('id')]) ?></form>
    <script src="/JavaScript/drop_user.js"></script>
</body>

</html>
