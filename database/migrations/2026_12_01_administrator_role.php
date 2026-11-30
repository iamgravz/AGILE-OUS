<?php

declare(strict_types=1);

// The Administrator role (Dec 1, 2026, owner's decision): system administration moves off the MSW Committee Head.
//
// - New role `admin`: users and roles (admin.users), settings, committees and positions (admin.settings), archive and
//   system health (backup.manage), and the audit log (audit.view, which the MSW Committee Head keeps too).
// - The MSW Committee Head loses admin.users, admin.settings and backup.manage, and keeps account approval (BR-21).
// - Two operational permissions that rode on those move to their own codes, kept by the MSW Committee Head:
//   member.manage (second committees, registration instructions) and recruitment.open_positions.
//
// On a fresh database this runs before the seeds, finds no rows to move, and the seeds then grant from
// config/permissions.php. On an existing one it moves the grants. Safe to run twice.
//
// After it runs, create the first Administrator, or nobody can manage users and settings:
//   php jobs/create_user.php it@example.com First Last admin
return static function (PDO $db): void {
    $roleId = static function (string $slug) use ($db): ?int {
        $statement = $db->prepare('SELECT role_id FROM roles WHERE slug = ?');
        $statement->execute([$slug]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    };
    $permissionId = static function (string $code, string $description) use ($db): int {
        $statement = $db->prepare('SELECT permission_id FROM permissions WHERE code = ?');
        $statement->execute([$code]);
        $id = $statement->fetchColumn();

        if ($id !== false) {
            return (int) $id;
        }

        $db->prepare('INSERT INTO permissions (code, description) VALUES (?, ?)')->execute([$code, $description]);

        return (int) $db->lastInsertId();
    };
    $grant = $db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE role_id = role_id');
    $revoke = $db->prepare('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?');

    $mswHead = $roleId('msw_head');

    // A fresh database: the seeds create everything from config/permissions.php.
    if ($mswHead === null) {
        return;
    }

    $admin = $roleId('admin');

    if ($admin === null) {
        $db->prepare('INSERT INTO roles (slug, role_name, description) VALUES (?, ?, ?)')->execute([
            'admin',
            'Administrator',
            'Users and roles, settings, committees and positions, elections setup, archive and system health. No welfare access.',
        ]);
        $admin = (int) $db->lastInsertId();
    }

    // Kept by the MSW Committee Head under their own codes, before the broad ones are taken away.
    $grant->execute([$mswHead, $permissionId('member.manage', 'Manage member records: second committees, registration instructions')]);
    $grant->execute([$mswHead, $permissionId('recruitment.open_positions', 'Choose which positions are open for application')]);

    foreach (['admin.users' => 'Manage users and roles', 'admin.settings' => 'Manage system settings', 'backup.manage' => 'Manage database backups'] as $code => $description) {
        $id = $permissionId($code, $description);
        $grant->execute([$admin, $id]);
        $revoke->execute([$mswHead, $id]);
    }

    $grant->execute([$admin, $permissionId('audit.view', 'View audit logs')]);

    $db->prepare('UPDATE roles SET description = ? WHERE role_id = ?')->execute([
        'Runs membership, recruitment, welfare and eligibility: final decisions, account approval (BR-21) and the audit log.',
        $mswHead,
    ]);
};
