<?php
// Loaded first by every PHP page: session, database, security helpers and
// everything the pages share.
//
//   require_role(Role::ADMIN)  only lets that role in, and checks the CSRF token on POST
//   require_post()             for pages that change data, so a plain link cannot run them
//   signed_in('user_id')       a detail of the person who is logged in
//   input('q'), input_id('id') what the visitor sent
//   e($value)                  escapes a value for HTML text and attributes
//   js($value)                 turns a value into a JavaScript literal, quotes included

session_start();
require __DIR__ . '/constants.php';
require __DIR__ . '/db.php';
require __DIR__ . '/calendar.php';
require __DIR__ . '/queries.php';
require __DIR__ . '/rules.php';
require __DIR__ . '/icons.php';
require __DIR__ . '/components.php';
require __DIR__ . '/layout.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function js(mixed $value): string
{
    return json_encode(
        $value,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
    );
}

/** Stops the request with a plain message. */
function deny(int $status, string $message): never
{
    http_response_code($status);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Not allowed</title></head>'
        . '<body><h1>Not allowed</h1><p>' . e($message) . '</p>'
        . '<p><a href="/PHP/login.php">Go to login</a></p></body></html>';
    exit;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** A value from the form, or else from the address. The first of these names that was sent, or ''. */
function input(string ...$names): string
{
    foreach ($names as $name) {
        $value = $_POST[$name] ?? $_GET[$name] ?? null;
        if (is_string($value)) {
            return $value;
        }
    }
    return '';
}

/** The same for a number, such as a user ID or a CRN. 0 when it was not sent. */
function input_id(string ...$names): int
{
    return (int) input(...$names);
}

// What the session remembers about the person who is logged in
const SESSION_DETAILS = ['user_id', 'first_name', 'last_name', 'user_type', 'email'];

/** Remembers this user, under a new session ID and CSRF token. */
function sign_in(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    foreach (SESSION_DETAILS as $detail) {
        $_SESSION["sess_$detail"] = $user[$detail];
    }
}

/** One of SESSION_DETAILS, or null when nobody is logged in. */
function signed_in(string $detail): mixed
{
    return $_SESSION["sess_$detail"] ?? null;
}

function csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        deny(Http::FORBIDDEN, 'This form has expired. Go back, reload the page and try again.');
    }
}

function require_role(string $role): void
{
    global $db;

    if (!signed_in('user_id')) {
        header('Location: /PHP/login.php');
        exit;
    }
    // Ask the database, so a deleted account loses access straight away.
    $type = db_value($db, 'select user_type from user where user_id = ?', [signed_in('user_id')]);
    if ($type !== $role) {
        deny(Http::FORBIDDEN, "This page is only for $role accounts.");
    }
    if (is_post()) {
        check_csrf();
    }
}

function require_post(): void
{
    if (!is_post()) {
        deny(Http::METHOD_NOT_ALLOWED, 'This action has to be started from its button.');
    }
}

/** Faculty may only open classes they teach. */
function require_own_class(PDO $db, mixed $crn): void
{
    if (!db_exists($db, 'select 1 from class_section where crn = ? and faculty_id = ?', [$crn, signed_in('user_id')])) {
        deny(Http::FORBIDDEN, 'You do not teach this class.');
    }
}

/** Faculty may only open records of students they advise or teach. */
function require_own_student(PDO $db, mixed $studentId): void
{
    $sql = 'select 1 from advisor where student_id = ? and faculty_id = ?
        union
        select 1 from student_history
        inner join class_section on class_section.crn = student_history.crn
        where student_history.student_id = ? and class_section.faculty_id = ?';
    $me = signed_in('user_id');
    if (!db_exists($db, $sql, [$studentId, $me, $studentId, $me])) {
        deny(Http::FORBIDDEN, 'You do not advise or teach this student.');
    }
}
