<?php

declare(strict_types=1);

// Shared by database/seed.php and the test fixtures in tests/Fixtures/.

/**
 * Inserts a row unless one matching $match exists, and returns its id.
 *
 * @param array<string, mixed> $match
 * @param array<string, mixed> $values
 */
function seed_row(PDO $db, string $table, string $idColumn, array $match, array $values = []): int
{
    $conditions = [];
    $params = [];

    foreach ($match as $column => $value) {
        $conditions[] = $value === null ? "`{$column}` IS NULL" : "`{$column}` = ?";

        if ($value !== null) {
            $params[] = $value;
        }
    }

    $find = $db->prepare("SELECT `{$idColumn}` FROM `{$table}` WHERE " . implode(' AND ', $conditions) . ' LIMIT 1');
    $find->execute($params);
    $existing = $find->fetchColumn();

    if ($existing !== false) {
        return (int) $existing;
    }

    $row = $match + $values;
    $columns = implode(', ', array_map(static fn (string $column): string => "`{$column}`", array_keys($row)));
    $placeholders = implode(', ', array_fill(0, count($row), '?'));

    $insert = $db->prepare("INSERT INTO `{$table}` ({$columns}) VALUES ({$placeholders})");
    $insert->execute(array_values($row));

    return (int) $db->lastInsertId();
}
