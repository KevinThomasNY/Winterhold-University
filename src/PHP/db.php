<?php
// Opens the $db connection used by every page, and the functions that run
// queries. Settings come from the environment (see .env.example), so no
// credentials live in the code.
//
//   db_run()     runs a query with bound values
//   db_all()     every row        db_column()  the first column of every row
//   db_row()     the first row    db_value()   the first value of the first row
//   db_exists()  true when a query finds anything
//   db_insert()  adds a row, given as column => value

try {
    $db = new PDO(
        'mysql:host=' . getenv('DB_HOST') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
        getenv('DB_USER'),
        getenv('DB_PASSWORD'),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(Http::UNAVAILABLE);
    exit('The database is unavailable. Please try again shortly.');
}

function db_run(PDO $db, string $sql, array $params = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function db_all(PDO $db, string $sql, array $params = []): array
{
    return db_run($db, $sql, $params)->fetchAll();
}

function db_row(PDO $db, string $sql, array $params = []): ?array
{
    return db_run($db, $sql, $params)->fetch() ?: null;
}

function db_column(PDO $db, string $sql, array $params = []): array
{
    return db_run($db, $sql, $params)->fetchAll(PDO::FETCH_COLUMN);
}

/** False when there is no row. */
function db_value(PDO $db, string $sql, array $params = []): mixed
{
    return db_run($db, $sql, $params)->fetchColumn();
}

function db_exists(PDO $db, string $sql, array $params = []): bool
{
    return db_value($db, "select exists ($sql)", $params) === 1;
}

/** Table and column names become part of the query, so they must never come from a visitor. */
function db_insert(PDO $db, string $table, array $row): void
{
    $columns = implode(', ', array_keys($row));
    $marks = implode(', ', array_fill(0, count($row), '?'));
    db_run($db, "insert into $table ($columns) values ($marks)", array_values($row));
}
