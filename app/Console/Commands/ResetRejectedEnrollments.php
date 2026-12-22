<?php

namespace App\Console\Commands;

use App\Models\CourseEnrollment;
use Illuminate\Console\Command;

class ResetRejectedEnrollments extends Command
{
    protected $signature = 'enrollments:reset-rejected';
    protected $description = 'Сбрасывает отклонённые заявки в pending через 24 часа';

    public function handle(): int
    {
        $enrollments = CourseEnrollment::where('status', 'rejected')
            ->whereNotNull('reviewed_at')
            ->where('reviewed_at', '<', now()->subDay())
            ->get();

        $count = 0;

        foreach ($enrollments as $enrollment) {
            $enrollment->update([
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            $count++;
        }

        $this->info("Сброшено заявок: {$count}");

        return self::SUCCESS;
    }
}
