<?php

namespace App\Commands;

use App\Models\RecurringSchedule;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ProcessRecurring extends BaseCommand
{
    protected $group       = 'Accounting';
    protected $name        = 'accounting:process-recurring';
    protected $description = 'Process due recurring invoice and bill schedules idempotently.';

    public function run(array $params): void
    {
        $model = model(RecurringSchedule::class);
        $today = date('Y-m-d');
        $due   = $model->where('status', 'active')
            ->where('next_run_date <=', $today)
            ->findAll();

        $processed = 0;

        foreach ($due as $schedule) {
            if (! RecurringSchedule::isDue($schedule, $today)) {
                continue;
            }

            $nextDate = RecurringSchedule::calculateNextRunDate((string) $schedule['next_run_date'], (string) $schedule['frequency']);
            $status   = (! empty($schedule['end_date']) && $nextDate > $schedule['end_date']) ? 'completed' : 'active';

            $model->update((int) $schedule['schedule_id'], [
                'next_run_date' => $nextDate,
                'last_run_at'   => date('Y-m-d H:i:s'),
                'status'        => $status,
            ]);
            $processed++;
        }

        CLI::write("Processed {$processed} due recurring schedule(s).", 'green');
    }
}
