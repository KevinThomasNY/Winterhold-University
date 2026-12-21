<?php
// Loaded first by every PHP page: session, database and security helpers.
//
//   require_role('Admin')  only lets that role in, and checks the CSRF token on POST
//   require_post()         for pages that change data, so a plain link cannot run them
//   e($value)              escapes a value for HTML text and attributes
//   js($value)             turns a value into a JavaScript literal, quotes included
//   db_run($db, $sql, [])  runs a query with bound values

session_start();
require __DIR__ . '/db.php';
require __DIR__ . '/calendar.php';
require __DIR__ . '/rules.php';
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

function db_run(PDO $db, string $sql, array $params = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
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
        deny(403, 'This form has expired. Go back, reload the page and try again.');
    }
}

function require_role(string $role): void
{
    global $db;

    if (empty($_SESSION['sess_user_id'])) {
        header('Location: /PHP/login.php');
        exit;
    }
    // Ask the database, so a deleted account loses access straight away.
    $type = db_run($db, 'select user_type from user where user_id = ?', [$_SESSION['sess_user_id']])->fetchColumn();
    if ($type !== $role) {
        deny(403, "This page is only for $role accounts.");
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
    }
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        deny(405, 'This action has to be started from its button.');
    }
}

/** Faculty may only open classes they teach. */
function require_own_class(PDO $db, mixed $crn): void
{
    $sql = 'select 1 from class_section where crn = ? and faculty_id = ?';
    if (!db_run($db, $sql, [$crn, $_SESSION['sess_user_id']])->fetchColumn()) {
        deny(403, 'You do not teach this class.');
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
    $me = $_SESSION['sess_user_id'];
    if (!db_run($db, $sql, [$studentId, $me, $studentId, $me])->fetchColumn()) {
        deny(403, 'You do not advise or teach this student.');
    }
}
