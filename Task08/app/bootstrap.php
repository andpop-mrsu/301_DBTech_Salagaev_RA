<?php
declare(strict_types=1);

session_start();

const APP_ROOT = __DIR__ . '/..';
const DB_PATH = APP_ROOT . '/data/car_wash.sqlite';

if (!is_file(DB_PATH)) {
    http_response_code(500);
    exit('Файл базы данных не найден. Создайте его, выполнив data/db_init.sql.');
}

$pdo = new PDO('sqlite:' . DB_PATH);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec('PRAGMA busy_timeout = 5000');

require_once __DIR__ . '/helpers.php';
