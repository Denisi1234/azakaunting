<?php

namespace App\Models;

use CodeIgniter\Model;
use DateInterval;
use DateTimeImmutable;

class RecurringSchedule extends Model
{
    protected $table         = 'recurring_schedules';
    protected $primaryKey    = 'schedule_id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id',
        'doc_type',
        'template_id',
        'frequency',
        'next_run_date',
        'end_date',
        'status',
        'last_run_at',
        'created_at',
    ];

    public static function calculateNextRunDate(string $currentDate, string $frequency): string
    {
        $date = new DateTimeImmutable($currentDate);

        $interval = match ($frequency) {
            'weekly'    => new DateInterval('P7D'),
            'quarterly' => new DateInterval('P3M'),
            'yearly'    => new DateInterval('P1Y'),
            default     => new DateInterval('P1M'),
        };

        return $date->add($interval)->format('Y-m-d');
    }

    public static function isDue(array $schedule, string $today): bool
    {
        if (($schedule['status'] ?? '') !== 'active') {
            return false;
        }

        $nextRun = (string) ($schedule['next_run_date'] ?? '');
        if ($nextRun === '' || $nextRun > $today) {
            return false;
        }

        $endDate = (string) ($schedule['end_date'] ?? '');
        if ($endDate !== '' && $nextRun > $endDate) {
            return false;
        }

        return true;
    }
}
