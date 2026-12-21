<?php
require __DIR__ . '/auth.php';

const HOME_PAGES = [
    Role::STUDENT => 'Student/student.php',
    Role::FACULTY => 'Faculty/faculty.php',
    Role::ADMIN => 'Admin/admin.php',
    Role::RESEARCHER => 'Researcher/researcher.php',
];

$message = '';
if (is_post()) {
    check_csrf();
    $user = db_row($db, 'select user.*, login.email, login.password from user
        inner join login on user.user_id = login.user_id where login.email = ?', [trim(input('username'))]);
    // Unknown emails are checked against a throwaway hash, so they take as long as real ones
    $hash = $user['password'] ?? password_hash('no such account', PASSWORD_DEFAULT);
    if (password_verify(input('password'), $hash) && $user && isset(HOME_PAGES[$user['user_type']])) {
        sign_in($user);
        header('Location: ' . HOME_PAGES[$user['user_type']]);
        exit;
    }
    $message = 'Invalid email or password!';
}

public_page_start('Login');
?>
            <form method="post">
                <?= csrf_field() ?>

                <?php login_field('Email address', 'username', 'email') ?>

                <?php login_field('Password', 'password', 'password') ?>

                <a href="forgot.php">Forgot your password?</a><br>
                <?= submit_button('Submit') ?>

                <span class="loginMsg"><?= e($message) ?></span>
            </form>
<?php public_page_end();
