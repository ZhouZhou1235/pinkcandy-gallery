<?php
// 数据库初始化脚本

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/config.php';

App\Database\Database::connect($config);

$connection = Illuminate\Database\Capsule\Manager::connection();
$tables = $connection->select(
    "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
);
$tableNames = array_map(static fn($table) => $table->name, $tables);
$databasePath = realpath($config['database']['sqlite']['database']) ?: $config['database']['sqlite']['database'];

echo "SQLite 数据库已就绪：{$databasePath}", PHP_EOL;
