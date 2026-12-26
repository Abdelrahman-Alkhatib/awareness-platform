<?php
// SQLite by default, so the project runs without a database server. MySQL is used when AWARE_DB names one, for example
// AWARE_DB="mysql:host=127.0.0.1;dbname=awareness;charset=utf8mb4" AWARE_DB_USER=... AWARE_DB_PASSWORD=...
declare(strict_types=1);

function db(): PDO
{
    static $db = null;
    if ($db) {
        return $db;
    }
    $source = getenv('AWARE_DB') ?: 'sqlite:' . dirname(__DIR__) . '/data/awareness.sqlite';
    $db = new PDO($source, getenv('AWARE_DB_USER') ?: null, getenv('AWARE_DB_PASSWORD') ?: null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    if (is_sqlite($db)) {
        $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
    }
    create_tables($db);
    return $db;
}

function is_sqlite(PDO $db): bool
{
    return $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
}

function create_tables(PDO $db): void
{
    $id = is_sqlite($db) ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $end = is_sqlite($db) ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    foreach ([
        "people (id $id, name VARCHAR(80) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role VARCHAR(10) NOT NULL DEFAULT 'learner', created INT NOT NULL)",
        "failures (id $id, who CHAR(64) NOT NULL, at INT NOT NULL)",
        "attempts (id $id, person INT NOT NULL, questions TEXT NOT NULL, started INT NOT NULL, finished INT NULL, score INT NULL, total INT NOT NULL, code CHAR(16) NULL UNIQUE, FOREIGN KEY (person) REFERENCES people(id) ON DELETE CASCADE)",
        'answers (attempt INT NOT NULL, question VARCHAR(20) NOT NULL, choice INT NOT NULL, PRIMARY KEY (attempt, question), FOREIGN KEY (attempt) REFERENCES attempts(id) ON DELETE CASCADE)',
        'inbox (person INT NOT NULL, email VARCHAR(20) NOT NULL, verdict VARCHAR(8) NOT NULL, correct INT NOT NULL, at INT NOT NULL, PRIMARY KEY (person, email), FOREIGN KEY (person) REFERENCES people(id) ON DELETE CASCADE)',
    ] as $table) {
        $db->exec('CREATE TABLE IF NOT EXISTS ' . $table . $end);
    }
}

function run(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function row(string $sql, array $values = []): ?array
{
    return run($sql, $values)->fetch() ?: null;
}

function rows(string $sql, array $values = []): array
{
    return run($sql, $values)->fetchAll();
}
