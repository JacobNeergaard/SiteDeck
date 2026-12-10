<?php
declare(strict_types=1);

$dataDirectory = dirname(__DIR__) . '/data';
if (!is_dir($dataDirectory)) {
    mkdir($dataDirectory, 0775, true);
}

$db = new PDO('sqlite:' . $dataDirectory . '/projects.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    url TEXT NOT NULL,
    logo_url TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)
SQL);
