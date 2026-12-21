<?php
require __DIR__ . '/auth.php';

$message = '';
if (is_post()) {
    check_csrf();
    // Same answer whether or not the account exists, so this page cannot be used to look up emails
    db_run($db, 'insert ignore into forgot_pw select email from login where email = ?', [trim(input('username'))]);
    $message = 'If that account exists, the Admin has been notified and will reset the password in 1-3 business days.';
}

public_page_start('Forgot Password');
?>
            <form method="post">
                <?= csrf_field() ?>

                <?php login_field('Email address', 'username', 'email') ?>

                <?= submit_button('Submit') ?>

                <span class="loginMsg"><?= e($message) ?></span>
            </form>
<?php public_page_end();
