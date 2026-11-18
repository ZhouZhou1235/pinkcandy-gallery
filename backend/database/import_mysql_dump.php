<?php
// 从phpmyadmin sql文件提取数据并导入sqlite
// php database/import_mysql_dump.php --input <导出文件> [--database <sqlite文件>] [--force] [--dry-run]

require __DIR__ . '/../vendor/autoload.php';

use App\Database\Database;
use Illuminate\Database\Capsule\Manager as DB;

const IMPORT_TABLES = [
    'user',
    'user_active',
    'gallery',
    'gallery_comment',
    'gallery_paw',
    'gallery_star',
    'tag',
    'tag_gallery',
    'user_watch',
    'board',
];

$exitCode = main($argv);
exit($exitCode);

function main(array $argv): int{
    try {
        $options = parseArguments($argv);
        if ($options['help']) {
            printUsage();
            return 0;
        }
        if ($options['input'] === null || $options['input'] === '') {
            throw new RuntimeException('请通过 --input 指定 MySQL 导出文件');
        }

        $inputPath = realpath($options['input']);
        if ($inputPath === false || !is_file($inputPath)) {
            throw new RuntimeException("找不到导出文件：{$options['input']}");
        }

        echo "读取导出文件：{$inputPath}", PHP_EOL;
        $sql = readDump($inputPath);
        $parsed = parseDump($sql);
        $rowCounts = $parsed['rowCounts'];

        if ($options['dryRun']) {
            echo '解析成功，共 ' . $parsed['statementCount'] . ' 条 INSERT 语句。', PHP_EOL;
            printSummary($rowCounts);
            return 0;
        }

        $config = require __DIR__ . '/../config/config.php';
        if ($options['database'] !== null && $options['database'] !== '') {
            $config['database']['sqlite']['database'] = $options['database'];
        }

        Database::connect($config);
        $pdo = DB::connection()->getPdo();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        validateSchema($pdo, $parsed['inserts']);

        $existingCounts = targetRowCounts($pdo);
        $hasExistingData = array_sum($existingCounts) > 0;
        if ($hasExistingData && !$options['force']) {
            echo '目标数据库已有数据：', PHP_EOL;
            printSummary($existingCounts);
            throw new RuntimeException('如需清空并覆盖，请追加 --force 参数（覆盖前会自动备份）');
        }

        if ($hasExistingData && $options['force']) {
            $databaseFile = databaseFile($pdo);
            if ($databaseFile !== null) {
                $backupFile = backupDatabase($pdo, $databaseFile);
                echo "已备份原数据库：{$backupFile}", PHP_EOL;
            }
        }

        $pdo->beginTransaction();
        try {
            clearTables($pdo);
            importInserts($pdo, $parsed['inserts']);
            $nextIds = resetSequences($pdo, $parsed['autoIncrement']);
            verifyCounts($pdo, $rowCounts);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // 将 WAL 内容合并回主数据库文件，便于直接备份/拷贝数据库文件
        try {
            $pdo->query('PRAGMA wal_checkpoint(TRUNCATE)')->fetchAll();
        } catch (Throwable $e) {
            // 其他连接占用时无法立即截断 WAL，不影响已提交的数据
        }

        echo '导入完成。', PHP_EOL;
        printSummary($rowCounts, $nextIds);
        echo '数据库文件：', (databaseFile($pdo) ?: '(内存数据库)'), PHP_EOL;
        return 0;
    } catch (Throwable $e) {
        fwrite(STDERR, '导入失败：' . $e->getMessage() . PHP_EOL);
        return 1;
    }
}

// 解析命令行参数
function parseArguments(array $argv): array{
    $options = [
        'input' => null,
        'database' => null,
        'force' => false,
        'dryRun' => false,
        'help' => false,
    ];

    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];
        if ($arg === '--help' || $arg === '-h') {
            $options['help'] = true;
        } elseif ($arg === '--force') {
            $options['force'] = true;
        } elseif ($arg === '--dry-run') {
            $options['dryRun'] = true;
        } elseif ($arg === '--input' || $arg === '-i') {
            if (!isset($argv[$i + 1])) {
                throw new RuntimeException('--input 缺少文件路径');
            }
            $options['input'] = $argv[++$i];
        } elseif (str_starts_with($arg, '--input=')) {
            $options['input'] = substr($arg, strlen('--input='));
        } elseif ($arg === '--database' || $arg === '-d') {
            if (!isset($argv[$i + 1])) {
                throw new RuntimeException('--database 缺少文件路径');
            }
            $options['database'] = $argv[++$i];
        } elseif (str_starts_with($arg, '--database=')) {
            $options['database'] = substr($arg, strlen('--database='));
        } elseif (str_starts_with($arg, '-')) {
            throw new RuntimeException("未知参数：{$arg}（使用 --help 查看用法）");
        } elseif ($options['input'] === null) {
            $options['input'] = $arg;
        } else {
            throw new RuntimeException("多余的参数：{$arg}");
        }
    }

    return $options;
}

function printUsage(): void{
    echo <<<'TEXT'
用法：
  php database/import_mysql_dump.php --input <MySQL导出文件.sql> [选项]

选项：
  -i, --input <file>      MySQL / phpMyAdmin 导出的 .sql 文件（必填）
  -d, --database <file>   覆盖目标 SQLite 文件路径（默认读取 config/config.php）
      --force             目标库已有数据时清空并覆盖，覆盖前自动备份
      --dry-run           只解析导出文件并显示各表行数，不写入数据库
  -h, --help              显示帮助

示例：
  php database/import_mysql_dump.php --input "C:\path\to\pinkcandy_gallery_save.sql"
  php database/import_mysql_dump.php -i save.sql --force

TEXT;
}

// 读取并检查导出文件
function readDump(string $path): string{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException("无法读取导出文件：{$path}");
    }
    if (str_starts_with($sql, "\xEF\xBB\xBF")) {
        $sql = substr($sql, 3);
    }
    if (trim($sql) === '') {
        throw new RuntimeException('导出文件内容为空');
    }
    if (preg_match('//u', $sql) !== 1) {
        throw new RuntimeException('导出文件不是有效的 UTF-8 文本，无法导入');
    }
    return $sql;
}

// 解析整份导出文件中的 INSERT 数据
function parseDump(string $sql): array{
    $inserts = [];
    $rowCounts = [];
    $statementCount = 0;
    $offset = 0;

    $headerPattern = '/^[ \t]*INSERT\s+INTO\s+`?([A-Za-z0-9_]+)`?\s*\(([^)]*)\)\s*VALUES\s*/mi';
    while (preg_match($headerPattern, $sql, $match, PREG_OFFSET_CAPTURE, $offset)) {
        $table = $match[1][0];
        if (!in_array($table, IMPORT_TABLES, true)) {
            throw new RuntimeException("导出文件包含未知数据表：{$table}");
        }

        $columns = parseColumnList($match[2][0], $table);
        $valuesStart = $match[0][1] + strlen($match[0][0]);
        $line = lineAt($sql, $match[0][1]);

        [$rows, $endOffset] = parseInsertValues($sql, $valuesStart, $table, $line);
        foreach ($rows as $row) {
            if (count($row) !== count($columns)) {
                throw new RuntimeException(
                    "表 {$table} 第 {$line} 行的字段数量不匹配：期望 " . count($columns) . '，实际 ' . count($row)
                );
            }
        }

        $inserts[$table][] = [
            'columns' => $columns,
            'rows' => $rows,
            'line' => $line,
        ];
        $rowCounts[$table] = ($rowCounts[$table] ?? 0) + count($rows);
        $statementCount++;
        $offset = $endOffset;
    }

    if ($statementCount === 0) {
        throw new RuntimeException('导出文件中没有找到 INSERT 数据');
    }

    return [
        'inserts' => $inserts,
        'rowCounts' => $rowCounts,
        'autoIncrement' => parseAutoIncrement($sql),
        'statementCount' => $statementCount,
    ];
}

// 解析 INSERT 的字段列表
function parseColumnList(string $list, string $table): array{
    if (preg_match_all('/`([^`]+)`/', $list, $matches)) {
        $columns = $matches[1];
    } else {
        $columns = array_map('trim', explode(',', $list));
        $columns = array_values(array_filter($columns, static fn($column) => $column !== ''));
    }

    if (count($columns) === 0) {
        throw new RuntimeException("表 {$table} 的 INSERT 语句缺少字段列表");
    }
    if (count($columns) !== count(array_unique($columns))) {
        throw new RuntimeException("表 {$table} 的 INSERT 语句包含重复字段");
    }
    return $columns;
}

// 解析 VALUES 后面的所有元组，返回行数据和语句结束位置
function parseInsertValues(string $sql, int $position, string $table, int $line): array{
    $length = strlen($sql);
    $rows = [];

    while (true) {
        $position = skipWhitespace($sql, $position);
        if ($position >= $length) {
            throw new RuntimeException("表 {$table} 第 {$line} 行的 INSERT 语句意外结束");
        }
        if ($sql[$position] === ';') {
            $position++;
            break;
        }
        if ($sql[$position] !== '(') {
            throw parseError($sql, $position, $table, 'VALUES 后应为左括号');
        }

        $position++;
        $row = [];
        while (true) {
            $position = skipWhitespace($sql, $position);
            [$value, $position] = parseValue($sql, $position, $table);
            $row[] = $value;
            $position = skipWhitespace($sql, $position);
            if ($position >= $length) {
                throw parseError($sql, $position, $table, '字段值后意外结束');
            }

            $char = $sql[$position];
            if ($char === ',') {
                $position++;
                continue;
            }
            if ($char === ')') {
                $position++;
                break;
            }
            throw parseError($sql, $position, $table, '字段值后应为逗号或右括号');
        }

        $rows[] = $row;
        $position = skipWhitespace($sql, $position);
        if ($position >= $length) {
            throw parseError($sql, $position, $table, '数据行后意外结束');
        }

        $char = $sql[$position];
        if ($char === ',') {
            $position++;
            continue;
        }
        if ($char === ';') {
            $position++;
            break;
        }
        throw parseError($sql, $position, $table, '数据行后应为逗号或分号');
    }

    return [$rows, $position];
}

// 解析单个字段值
function parseValue(string $sql, int $position, string $table): array{
    $length = strlen($sql);
    if ($position >= $length) {
        throw new RuntimeException("表 {$table} 的字段值意外结束");
    }

    $char = $sql[$position];
    if ($char === "'" || $char === '"') {
        return parseQuotedString($sql, $position, $table);
    }

    $start = $position;
    while ($position < $length) {
        $char = $sql[$position];
        if ($char === ',' || $char === ')' || $char === ' ' || $char === "\t" || $char === "\r" || $char === "\n") {
            break;
        }
        $position++;
    }

    $token = substr($sql, $start, $position - $start);
    if ($token === '') {
        throw parseError($sql, $position, $table, '字段值为空');
    }

    $upper = strtoupper($token);
    if ($upper === 'NULL') {
        return [null, $position];
    }
    if ($upper === 'TRUE') {
        return [1, $position];
    }
    if ($upper === 'FALSE') {
        return [0, $position];
    }
    if (preg_match('/^[+-]?\d+$/', $token)) {
        return [(int)$token, $position];
    }
    if (preg_match('/^[+-]?(?:\d+\.\d*|\.\d+|\d+[eE][+-]?\d+)$/', $token)) {
        return [(float)$token, $position];
    }
    if (preg_match('/^0x[0-9A-Fa-f]+$/', $token)) {
        return [hexdec(substr($token, 2)), $position];
    }

    throw parseError($sql, $position, $table, "无法识别的字段值：{$token}");
}

// 解析 MySQL 单引号/双引号字符串，处理反斜杠转义和重复引号
function parseQuotedString(string $sql, int $position, string $table): array{
    $quote = $sql[$position];
    $length = strlen($sql);
    $position++;
    $value = '';

    while ($position < $length) {
        $char = $sql[$position];
        if ($char === '\\') {
            if ($position + 1 >= $length) {
                throw parseError($sql, $position, $table, '字符串末尾存在不完整的转义');
            }
            $next = $sql[$position + 1];
            switch ($next) {
                case '0':
                    $value .= "\0";
                    break;
                case "'":
                    $value .= "'";
                    break;
                case '"':
                    $value .= '"';
                    break;
                case 'b':
                    $value .= "\x08";
                    break;
                case 'n':
                    $value .= "\n";
                    break;
                case 'r':
                    $value .= "\r";
                    break;
                case 't':
                    $value .= "\t";
                    break;
                case 'Z':
                    $value .= "\x1A";
                    break;
                case '\\':
                    $value .= '\\';
                    break;
                case '%':
                    $value .= '\\%';
                    break;
                case '_':
                    $value .= '\\_';
                    break;
                default:
                    // MySQL 对未知转义会丢弃反斜杠
                    $value .= $next;
                    break;
            }
            $position += 2;
            continue;
        }

        if ($char === $quote) {
            if ($position + 1 < $length && $sql[$position + 1] === $quote) {
                $value .= $quote;
                $position += 2;
                continue;
            }
            $position++;
            return [$value, $position];
        }

        $value .= $char;
        $position++;
    }

    throw parseError($sql, $position, $table, '字符串缺少结束引号');
}

// 解析 AUTO_INCREMENT=n，保留导入后的下一个自增 ID
function parseAutoIncrement(string $sql): array{
    $result = [];
    if (preg_match_all('/ALTER\s+TABLE\s+`([^`]+)`\s+([\s\S]*?);/i', $sql, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            if (preg_match('/AUTO_INCREMENT\s*=\s*(\d+)/i', $match[2], $increment)) {
                $result[$match[1]] = (int)$increment[1];
            }
        }
    }
    return $result;
}

function skipWhitespace(string $sql, int $position): int{
    return $position + strspn($sql, " \t\r\n", $position);
}

function lineAt(string $sql, int $position): int{
    return substr_count(substr($sql, 0, $position), "\n") + 1;
}

function parseError(string $sql, int $position, string $table, string $message): RuntimeException{
    return new RuntimeException("解析表 {$table} 的数据失败（第 " . lineAt($sql, $position) . " 行）：{$message}");
}

// 校验 SQLite 中是否存在所有目标表及字段
function validateSchema(PDO $pdo, array $inserts): void{
    $tableColumns = [];
    foreach (IMPORT_TABLES as $table) {
        $rows = $pdo->query('PRAGMA table_info("' . $table . '")')->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) === 0) {
            throw new RuntimeException("SQLite 数据库缺少表 {$table}，请先运行 php database/init.php");
        }
        $tableColumns[$table] = array_column($rows, 'name');
    }

    foreach ($inserts as $table => $statements) {
        foreach ($statements as $statement) {
            foreach ($statement['columns'] as $column) {
                if (!in_array($column, $tableColumns[$table], true)) {
                    throw new RuntimeException("SQLite 表 {$table} 缺少字段 {$column}");
                }
            }
        }
    }
}

function targetRowCounts(PDO $pdo): array{
    $counts = [];
    foreach (IMPORT_TABLES as $table) {
        $counts[$table] = (int)$pdo->query('SELECT COUNT(*) FROM "' . $table . '"')->fetchColumn();
    }
    return $counts;
}

function databaseFile(PDO $pdo): ?string{
    foreach ($pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC) as $database) {
        if ($database['name'] === 'main') {
            return $database['file'] !== '' ? $database['file'] : null;
        }
    }
    return null;
}

function backupDatabase(PDO $pdo, string $databaseFile): string{
    $base = $databaseFile . '.bak-' . date('Ymd-His');
    $backupFile = $base;
    $index = 1;
    while (file_exists($backupFile)) {
        $backupFile = $base . '-' . $index;
        $index++;
    }

    $pdo->exec('VACUUM INTO ' . $pdo->quote($backupFile));
    return $backupFile;
}

function clearTables(PDO $pdo): void{
    foreach (array_reverse(IMPORT_TABLES) as $table) {
        $pdo->exec('DELETE FROM "' . $table . '"');
    }
}

function importInserts(PDO $pdo, array $inserts): void{
    $prepared = [];
    foreach ($inserts as $table => $statements) {
        foreach ($statements as $statement) {
            $columns = $statement['columns'];
            $key = $table . "\0" . implode("\0", $columns);
            if (!isset($prepared[$key])) {
                $quotedColumns = array_map(
                    static fn($column) => '"' . str_replace('"', '""', $column) . '"',
                    $columns
                );
                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $prepared[$key] = $pdo->prepare(
                    'INSERT INTO "' . $table . '" (' . implode(', ', $quotedColumns) . ') VALUES (' . $placeholders . ')'
                );
            }

            $stmt = $prepared[$key];
            foreach ($statement['rows'] as $row) {
                foreach ($row as $index => $value) {
                    if ($value === null) {
                        $type = PDO::PARAM_NULL;
                    } elseif (is_int($value)) {
                        $type = PDO::PARAM_INT;
                    } else {
                        $type = PDO::PARAM_STR;
                    }
                    $stmt->bindValue($index + 1, $value, $type);
                }
                $stmt->execute();
            }
        }
    }
}

// 根据导入数据重置 sqlite_sequence，保持原来的下一个自增 ID
function resetSequences(PDO $pdo, array $autoIncrement): array{
    $hasSequenceTable = (int)$pdo->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'sqlite_sequence'"
    )->fetchColumn() > 0;
    if (!$hasSequenceTable) {
        return [];
    }

    $autoTables = $pdo->query(
        "SELECT name FROM sqlite_master WHERE type = 'table' AND sql LIKE '%AUTOINCREMENT%'"
    )->fetchAll(PDO::FETCH_COLUMN);

    $nextIds = [];
    $delete = $pdo->prepare('DELETE FROM sqlite_sequence WHERE name = ?');
    $insert = $pdo->prepare('INSERT INTO sqlite_sequence (name, seq) VALUES (?, ?)');

    foreach ($autoTables as $table) {
        $maxId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM "' . $table . '"')->fetchColumn();
        $nextId = isset($autoIncrement[$table])
            ? max($maxId + 1, $autoIncrement[$table])
            : $maxId + 1;
        $sequence = $nextId - 1;

        $delete->execute([$table]);
        if ($sequence > 0) {
            $insert->execute([$table, $sequence]);
        }
        $nextIds[$table] = $nextId;
    }

    return $nextIds;
}

function verifyCounts(PDO $pdo, array $expectedCounts): void{
    foreach (IMPORT_TABLES as $table) {
        $actual = (int)$pdo->query('SELECT COUNT(*) FROM "' . $table . '"')->fetchColumn();
        $expected = $expectedCounts[$table] ?? 0;
        if ($actual !== $expected) {
            throw new RuntimeException("表 {$table} 行数校验失败：期望 {$expected}，实际 {$actual}");
        }
    }
}

function printSummary(array $rowCounts, array $nextIds = []): void{
    $total = 0;
    foreach (IMPORT_TABLES as $table) {
        $count = $rowCounts[$table] ?? 0;
        $total += $count;
        $suffix = isset($nextIds[$table]) ? "  下一个自增 ID：{$nextIds[$table]}" : '';
        printf("  %-18s %8d 行%s\n", $table, $count, $suffix);
    }
    printf("  %-18s %8d 行\n", '合计', $total);
}
