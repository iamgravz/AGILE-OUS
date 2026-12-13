<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use PDO;
use RuntimeException;

/**
 * Daily database backups: mysqldump, gzipped, into storage/backups. A new file replaces today's only once it is
 * complete. Pruning only ever touches files this service named, and only runs after a good backup.
 *
 * Where PHP cannot start mysqldump (shared hosting such as Hostinger disables proc_open), the same kind of file is
 * written by PHP over the app's own database connection: DROP and CREATE for every table, then its rows as INSERTs.
 * It restores the same way (docs/restore.md).
 */
final class BackupService
{
    public const KEEP_DAYS = 30;
    private const FILE_PATTERN = '/^agile_(\d{4}-\d{2}-\d{2})\.sql\.gz$/';

    /** Common places mysqldump lives, for when it is not on the PATH. */
    private const WINDOWS_PATHS = [
        'C:/xampp/mysql/bin/mysqldump.exe',
        'C:/Program Files/MySQL/MySQL Server 8.4/bin/mysqldump.exe',
        'C:/Program Files/MySQL/MySQL Server 8.0/bin/mysqldump.exe',
    ];

    private readonly string $directory;

    private const INSERT_BATCH = 200;

    /** @param bool|null $withPhp true to always dump with PHP, false to always use mysqldump, null to choose */
    public function __construct(?string $directory = null, private readonly ?string $mysqldumpPath = null, private readonly ?bool $withPhp = null)
    {
        $this->directory = rtrim($directory ?? ((string) config('app.backup.directory') ?: Config::basePath('storage/backups')), '/\\');
    }

    /** @return array{file: string, size: int} */
    public function run(): array
    {
        if (!extension_loaded('zlib')) {
            throw new RuntimeException('The PHP zlib extension is needed to compress backups.');
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0750, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Could not create the backup folder.');
        }

        $file = 'agile_' . date('Y-m-d') . '.sql.gz';
        $temporary = "{$this->directory}/{$file}.tmp";

        try {
            ($this->withPhp ?? !function_exists('proc_open')) ? $this->phpDumpTo($temporary) : $this->dumpTo($temporary);

            if (!rename($temporary, "{$this->directory}/{$file}")) {
                throw new RuntimeException('Could not save the finished backup.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }

        return ['file' => $file, 'size' => (int) filesize("{$this->directory}/{$file}")];
    }

    /** @return list<string> The names of the backups removed: only this service's own files, past the limit. */
    public function prune(?int $today = null): array
    {
        $cutoff = date('Y-m-d', ($today ?? time()) - self::KEEP_DAYS * 86400);
        $removed = [];

        foreach (scandir($this->directory) ?: [] as $name) {
            if (preg_match(self::FILE_PATTERN, $name, $match) === 1 && $match[1] < $cutoff && unlink("{$this->directory}/{$name}")) {
                $removed[] = $name;
            }
        }

        return $removed;
    }

    /** @return array{file: string, size: int, modified: int}|null */
    public function latest(): ?array
    {
        $names = array_values(array_filter(scandir($this->directory) ?: [], static fn (string $name): bool => preg_match(self::FILE_PATTERN, $name) === 1));

        if ($names === []) {
            return null;
        }

        rsort($names);
        $path = "{$this->directory}/{$names[0]}";

        return ['file' => $names[0], 'size' => (int) filesize($path), 'modified' => (int) filemtime($path)];
    }

    private function dumpTo(string $path): void
    {
        $database = config('app.database');
        $command = [
            $this->mysqldump(),
            '--single-transaction', '--routines', '--no-tablespaces', '--default-character-set=utf8mb4',
            '-h', (string) $database['host'], '-P', (string) $database['port'], '-u', (string) $database['user'],
            (string) $database['name'],
        ];
        // The password goes through the environment, so it never shows in a process list.
        $environment = getenv();

        if ((string) $database['pass'] !== '') {
            $environment['MYSQL_PWD'] = (string) $database['pass'];
        }

        $errors = tempnam(sys_get_temp_dir(), 'agile');
        $process = @proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', $errors, 'w']], $pipes, null, $environment);

        if (!is_resource($process)) {
            unlink($errors);

            throw new RuntimeException('Could not start mysqldump.');
        }

        $gzip = gzopen($path, 'wb6');
        $tail = '';

        while (!feof($pipes[1])) {
            $chunk = (string) fread($pipes[1], 1 << 16);
            gzwrite($gzip, $chunk);
            $tail = substr($tail . $chunk, -200);
        }

        gzclose($gzip);
        fclose($pipes[1]);
        $code = proc_close($process);
        $message = trim((string) file_get_contents($errors));
        unlink($errors);

        if ($code !== 0 || !str_contains($tail, 'Dump completed')) {
            throw new RuntimeException('mysqldump did not finish (exit ' . $code . '): ' . mb_substr($message, 0, 300));
        }
    }

    /** The dump without mysqldump: structure and rows of every table, in one gzipped SQL file. */
    private function phpDumpTo(string $path): void
    {
        $pdo = Database::connection();
        $gzip = gzopen($path, 'wb6');

        if ($gzip === false) {
            throw new RuntimeException('Could not write the backup file.');
        }

        // One snapshot for every table, as mysqldump --single-transaction does: a change saved while the backup runs
        // is either in all of it or in none, so related rows always match. Inside a caller's transaction the snapshot
        // is already there, and starting another would commit theirs.
        $snapshot = !$pdo->inTransaction();

        if ($snapshot) {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
        }

        try {
            gzwrite($gzip, '-- AGILE database backup, written by PHP, ' . date('Y-m-d H:i:s') . "\n"
                . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\n\n");

            foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$table]) {
                $quoted = '`' . str_replace('`', '``', (string) $table) . '`';
                $create = $pdo->query("SHOW CREATE TABLE {$quoted}")->fetch(PDO::FETCH_NUM)[1];
                gzwrite($gzip, "DROP TABLE IF EXISTS {$quoted};\n{$create};\n");

                // Generated columns are left out, as mysqldump does: MySQL computes them again on restore.
                $columns = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND EXTRA NOT LIKE '%GENERATED%' ORDER BY ORDINAL_POSITION");
                $columns->execute([$table]);
                $names = array_map(static fn (string $name): string => '`' . str_replace('`', '``', $name) . '`', $columns->fetchAll(PDO::FETCH_COLUMN));
                $list = implode(', ', $names);
                $insert = "INSERT INTO {$quoted} ({$list}) VALUES\n";

                $rows = $pdo->query("SELECT {$list} FROM {$quoted}");
                $batch = [];

                while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
                    $batch[] = '(' . implode(',', array_map(static fn (mixed $value): string => $value === null ? 'NULL' : $pdo->quote((string) $value), $row)) . ')';

                    if (count($batch) === self::INSERT_BATCH) {
                        gzwrite($gzip, $insert . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    gzwrite($gzip, $insert . implode(",\n", $batch) . ";\n");
                }

                gzwrite($gzip, "\n");
            }

            gzwrite($gzip, "SET UNIQUE_CHECKS=1;\nSET FOREIGN_KEY_CHECKS=1;\n-- Dump completed " . date('Y-m-d H:i:s') . "\n");
        } finally {
            gzclose($gzip);

            if ($snapshot) {
                $pdo->exec('COMMIT');
            }
        }
    }

    private function mysqldump(): string
    {
        $configured = $this->mysqldumpPath ?? (string) config('app.backup.mysqldump');

        if ($configured !== '') {
            return $configured;
        }

        foreach ([...self::WINDOWS_PATHS, ...(glob('C:/laragon/bin/mysql/*/bin/mysqldump.exe') ?: [])] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return 'mysqldump';
    }
}
