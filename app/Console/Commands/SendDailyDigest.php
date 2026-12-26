<?php

namespace App\Console\Commands;

use App\Mail\DailyDigestMail;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendDailyDigest extends Command
{
    protected $signature = 'reports:digest {--date= : Date to report (Y-m-d, default yesterday)}';

    protected $description = 'Email the daily helpdesk digest to active admins';

    public function handle(ReportService $reports): int
    {
        try {
            $date = $this->option('date')
                ? Carbon::parse((string) $this->option('date'))
                : now()->subDay();
        } catch (\Throwable) {
            $this->error('Invalid --date value.');

            return self::FAILURE;
        }

        $day = $date->toDateString();
        $report = $reports->overview($day, $day);

        $emails = User::role('admin')
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            $this->info('No active admins to notify.');

            return self::SUCCESS;
        }

        foreach ($emails as $email) {
            Mail::to($email)->queue(new DailyDigestMail($report, $day));
        }

        $this->info("Daily digest queued for {$emails->count()} admin(s) ({$day}).");

        return self::SUCCESS;
    }
}
