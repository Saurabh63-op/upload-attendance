<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Services\PunchPhoto;
use Illuminate\Console\Command;

class PurgeAttendancePhotos extends Command
{
    protected $signature = 'attendance:purge-photos {--days= : Override the retention period}';

    protected $description = 'Delete check-in/out photos older than the retention period (config face.photo_retention_days)';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('face.photo_retention_days'));
        $cutoff = now()->subDays($days)->toDateString();
        $count = 0;

        Attendance::where('duty_date', '<', $cutoff)
            ->where(fn ($q) => $q->whereNotNull('check_in_photo')->orWhereNotNull('check_out_photo'))
            ->chunkById(200, function ($rows) use (&$count) {
                foreach ($rows as $a) {
                    PunchPhoto::deleteFor($a);
                    $a->forceFill(['check_in_photo' => null, 'check_out_photo' => null])->save();
                    $count++;
                }
            });

        $this->info("Removed photos from {$count} record(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
