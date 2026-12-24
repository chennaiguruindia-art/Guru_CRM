<?php

namespace App\Console\Commands;

use App\Models\Holiday;
use Illuminate\Console\Command;

class NotifyTodayHolidays extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'holidays:notify-today';

    /**
     * The console command description.
     */
    protected $description = 'Send FCM push notifications to employees if today (IST) is a declared holiday';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = now('Asia/Kolkata')->toDateString();

        $holidays = Holiday::whereDate('date', $today)->get();

        if ($holidays->isEmpty()) {
            $this->info("No holidays scheduled for {$today}.");

            return self::SUCCESS;
        }

        foreach ($holidays as $holiday) {
            $result = $holiday->notifyEmployees('today');
            $this->info("Holiday \"{$holiday->title}\" ({$today}): sent={$result['sent']}, failed={$result['failed']}");
        }

        return self::SUCCESS;
    }
}
