<?php

declare(strict_types=1);

use App\Models\MemberRepository;

// Member numbers become AGILE-{year}-{8 random letters and digits}, such as AGILE-2026-7KQ2X9MD (Dec 8, 2026, decided
// by the project owner). Numbers in the old AGILE-2026-0001 form get a new one with the same year, and the ID and
// certificate serials that carry the number follow it. Safe to run twice: new numbers never match the old form.
return static function (PDO $db): void {
    $old = $db->query("SELECT member_id, member_no FROM members WHERE member_no REGEXP '^AGILE-[0-9]{4}-[0-9]{4}$'")->fetchAll(PDO::FETCH_ASSOC);

    if ($old === []) {
        return;
    }

    $taken = $db->prepare('SELECT 1 FROM members WHERE member_no = ?');
    $member = $db->prepare('UPDATE members SET member_no = ? WHERE member_id = ?');
    $serials = $db->prepare('UPDATE digital_credentials SET serial_no = REPLACE(serial_no, ?, ?) WHERE member_id = ?');

    $own = !$db->inTransaction();

    if ($own) {
        $db->beginTransaction();
    }

    try {
        foreach ($old as $row) {
            $year = (int) substr((string) $row['member_no'], 6, 4);

            do {
                $new = MemberRepository::formatMemberNo($year);
                $taken->execute([$new]);
            } while ($taken->fetchColumn() !== false);

            $member->execute([$new, $row['member_id']]);
            $serials->execute(['-' . $row['member_no'] . '-', '-' . $new . '-', $row['member_id']]);
        }

        if ($own) {
            $db->commit();
        }
    } catch (Throwable $exception) {
        if ($own) {
            $db->rollBack();
        }

        throw $exception;
    }
};
