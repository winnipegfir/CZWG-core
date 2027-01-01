<?php

namespace App\Console;

use App\Console\Commands\ActivityLog;
use App\Console\Commands\CheckVisitHours;
use App\Console\Commands\CollectOperationalOverview;
use App\Console\Commands\CurrencyCheck;
use App\Console\Commands\EventReminders;
use App\Console\Commands\PurgeExpiredBookings;
use App\Console\Commands\PurgeExpiredTrainingSlots;
use App\Console\Commands\RatingUpdate;
use App\Console\Commands\SyncAcademyVatcanRoster;
use App\Console\Commands\AcademyPendingAssessments;
use App\Console\Commands\WarmVatsimActivityCache;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('controllers:announce-online')->everyMinute()->withoutOverlapping(10)->runInBackground();
        $schedule->command('sector-files:publish-due')->everyMinute()->withoutOverlapping(10);

        // * * * * * schedulers
        $schedule->command(ActivityLog::class)->everyMinute()->evenInMaintenanceMode();
        $schedule->command(EventReminders::class)->everyMinute();
        $schedule->command(PurgeExpiredBookings::class)->everyMinute();
        $schedule->command(PurgeExpiredTrainingSlots::class)->everyMinute();
        $schedule->command(WarmVatsimActivityCache::class)->everyMinute();
        $schedule->command(CollectOperationalOverview::class)->everyFiveMinutes()->withoutOverlapping()->evenInMaintenanceMode();
        $schedule->call(function () {
            file_get_contents(config('cronurls.minute'));
        })->everyMinute();

        // Public roster fallback is intentionally polite: one request per hour.
        $schedule->command(SyncAcademyVatcanRoster::class)->hourly()->withoutOverlapping();

        // The dashboard exposes at most 90 days. Retain a 180-day recovery
        // buffer and remove older operational records automatically.
        $schedule->call(function () {
            app(\App\Services\OperationalOverviewCollector::class)->purgeExpired();
        })->daily()->name('purge-operational-overview')->withoutOverlapping();

        // 0 0 * * * schedulers
        $schedule->command(RatingUpdate::class)->daily();
        $schedule->call(function () {
            file_get_contents(config('cronurls.daily'));
        })->daily();

        // 0 0 1 * * schedulers
        $schedule->command(AcademyPendingAssessments::class)
            ->monthlyOn(1, '08:00')
            ->timezone('America/Winnipeg')
            ->withoutOverlapping();
        $schedule->command(CheckVisitHours::class)->monthly();
        $schedule->call(function () {
            file_get_contents(config('cronurls.monthly'));
        })->monthly();

        // GRP requires quarterly review
        $schedule->command(CurrencyCheck::class)->quarterly();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
