<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Which scheduled jobs are due, for hosts that allow one cron line only or cannot start other processes (Hostinger).
 * jobs/scheduler.php runs every 5 minutes and runs what this returns. A job is due when it has not started since its
 * latest scheduled time, so a missed check is made up at the next one. The times follow docs/scheduling.md and
 * SystemHealthService::JOBS, in Asia/Manila time.
 */
final class JobScheduler
{
    /** job => [script, options, 'every 5 minutes' | 'hourly' | 'daily HH:MM'] */
    public const SCHEDULE = [
        'send_email_queue' => ['send_email_queue', [], 'every 5 minutes'],
        'close_vacancies' => ['close_vacancies', [], 'daily 00:05'],
        'backup_database' => ['backup_database', [], 'daily 02:00'],
        'cleanup_expired' => ['cleanup_expired', [], 'daily 02:30'],
        'account_digest' => ['account_digest', [], 'daily 08:00'],
        'credential_digest' => ['credential_digest', [], 'daily 08:00'],
        'role_expiration_reminders' => ['role_expiration_reminders', [], 'daily 08:00'],
        'welfare_followups' => ['welfare_followups', [], 'daily 08:00'],
        'welfare_followups_urgent' => ['welfare_followups', ['--urgent'], 'hourly'],
        'interview_reminders' => ['interview_reminders', [], 'hourly'],
        'eligibility_reminders' => ['eligibility_reminders', [], 'daily 09:00'],
        'application_reminders' => ['application_reminders', [], 'daily 09:00'],
    ];

    /**
     * @param array<string, array<string, mixed>> $latestRuns job => its latest run, from JobRunRepository::latestByJob()
     * @return list<string> The jobs to run now, in the order above.
     */
    public static function due(array $latestRuns, int $now): array
    {
        $due = [];

        foreach (self::SCHEDULE as $job => [, , $rule]) {
            $lastStart = isset($latestRuns[$job]['started_at']) ? (int) strtotime((string) $latestRuns[$job]['started_at']) : null;

            if ($lastStart === null || $lastStart < self::latestSlot($rule, $now)) {
                $due[] = $job;
            }
        }

        return $due;
    }

    /** The most recent time, at or before $now, that the rule asks for a run. */
    public static function latestSlot(string $rule, int $now): int
    {
        if ($rule === 'every 5 minutes') {
            // Any run in the last 4 minutes counts, so a check that starts a little early does not run it twice.
            return $now - 240;
        }

        if ($rule === 'hourly') {
            return (int) strtotime(date('Y-m-d H:00:00', $now));
        }

        if (preg_match('/^daily (\d{2}):(\d{2})$/', $rule, $time) !== 1) {
            throw new \InvalidArgumentException("Unknown schedule: {$rule}");
        }

        $today = (int) strtotime(date('Y-m-d', $now) . " {$time[1]}:{$time[2]}:00");

        return $today <= $now ? $today : (int) strtotime('-1 day', $today);
    }
}
