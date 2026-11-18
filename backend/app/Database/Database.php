<?php
// 数据库连接类
namespace App\Database;

use Illuminate\Database\Capsule\Manager as Capsule;
use RuntimeException;

class Database{
    // 初始化数据库连接
    public static function connect(array $config){
        $sqlite = $config['database']['sqlite'] ?? [];
        $databasePath = self::prepareDatabaseFile($sqlite['database'] ?? '');

        $capsule = new Capsule;
        $capsule->addConnection([
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => $sqlite['prefix'] ?? '',
            'foreign_key_constraints' => $sqlite['foreign_key_constraints'] ?? true,
            'busy_timeout' => (int)($sqlite['busy_timeout'] ?? 5000),
            'journal_mode' => $sqlite['journal_mode'] ?? 'WAL',
            'synchronous' => $sqlite['synchronous'] ?? 'NORMAL',
        ]);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        self::initializeSchema($capsule, $sqlite['schema'] ?? null);

        return $capsule;
    }

    // 确保数据库文件及其所在目录存在
    private static function prepareDatabaseFile(string $path): string{
        if ($path === '') {
            throw new RuntimeException('未配置 SQLite 数据库路径');
        }
        if ($path === ':memory:') {
            return $path;
        }

        $path = self::absolutePath($path);
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new RuntimeException("无法创建 SQLite 数据库目录：{$directory}");
        }
        if (!file_exists($path) && !touch($path)) {
            throw new RuntimeException("无法创建 SQLite 数据库文件：{$path}");
        }

        return realpath($path) ?: $path;
    }

    // 数据库为空时自动建表
    private static function initializeSchema(Capsule $capsule, ?string $schemaFile): void{
        $connection = $capsule->getConnection();
        if ($connection->getSchemaBuilder()->hasTable('user')) {
            return;
        }

        if ($schemaFile === null || $schemaFile === '') {
            $schemaFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sqlite.sql';
        } else {
            $schemaFile = self::absolutePath($schemaFile);
        }

        if (!is_file($schemaFile)) {
            throw new RuntimeException("找不到 SQLite 数据库结构文件：{$schemaFile}");
        }
        $sql = file_get_contents($schemaFile);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException("无法读取 SQLite 数据库结构文件：{$schemaFile}");
        }

        $connection->unprepared($sql);
    }

    // 得到绝对路径
    private static function absolutePath(string $path): string{
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

        $isWindowsAbsolute = strlen($path) > 2
            && ctype_alpha($path[0])
            && $path[1] === ':'
            && $path[2] === DIRECTORY_SEPARATOR;
        $isAbsolute = str_starts_with($path, DIRECTORY_SEPARATOR) || $isWindowsAbsolute;

        if ($isAbsolute) {
            return $path;
        }

        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $path;
    }
}
