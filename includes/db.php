<?php
function db(): PDO {
    static $connection;
    if (!$connection) {
        $host = getenv('PUZZLE_DB_HOST');
        $port = getenv('PUZZLE_DB_PORT') ?: 3306;
        $name = getenv('PUZZLE_DB_NAME');
        $connection = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            getenv('PUZZLE_DB_USER'), getenv('PUZZLE_DB_PASS'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
    }
    return $connection;
}
function query(string $sql, ...$values): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($values);
    return $stmt;
}
function row(string $sql, ...$values) {
    return query($sql,...$values)->fetch();
}
function transaction(callable $task) {
    db()->beginTransaction();
    try {
        $value = $task();
        db()->commit();
        return $value;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}
