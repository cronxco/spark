<?php

use App\Jobs\CheckIntegrationUpdates;
use App\Jobs\Fetch\CheckCookieExpiryJob;
use App\Jobs\Fetch\RefreshExpiringCookies;
use App\Jobs\Flint\TriggerFlintDigestRoutineJob;
use App\Jobs\Flint\TriggerFlintRoutineJob;
use App\Jobs\GoCardless\CheckGoCardlessConsentExpiry;
use App\Jobs\Knowledge\MaintainTasks;
use App\Jobs\Metrics\CalculateMetricStatisticsJob;
use App\Jobs\Metrics\GenerateMetricInsightsJob;
use App\Jobs\TaskPipeline\DispatchRetrospectiveAnomalyTasksJob;
use App\Models\Event;
use App\Models\User;
use App\Services\EffectiveTimezoneResolver;
use App\Services\Flint\FlintScheduleService;
use App\Services\Flint\FlintScheduleSettings;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;
use Laravel\Horizon\Console\SnapshotCommand;
use Laravel\Horizon\Horizon;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job((new MaintainTasks)->onQueue('pull'))
    ->everyMinute()->withoutOverlapping()->onOneServer();

// Schedule integration update check job every minute
Schedule::job(new CheckIntegrationUpdates)
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->sentryMonitor();

// Relearn what is usual for every metric each night (baselines, day types)
Schedule::job(new CalculateMetricStatisticsJob(judgedOnly: true))
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->onOneServer()
    ->sentryMonitor();

// Work out the day's metric insights; hourly, so each shows once its data is final
Schedule::job(new GenerateMetricInsightsJob)
    ->hourlyAt(40)
    ->withoutOverlapping()
    ->onOneServer()
    ->sentryMonitor();

// Detect retrospective metric anomalies daily via task pipeline
Schedule::job(new DispatchRetrospectiveAnomalyTasksJob)
    ->hourlyAt(25)
    ->withoutOverlapping()
    ->onOneServer()
    ->sentryMonitor();

// Sweep a small recent receipt batch for review-only proposals. This never
// creates automatic historical links and leaves explicit user dismissals alone.
Schedule::command('receipt-matching:backfill --dispatch --limit=25 --recent-days=60 --retry-after-days=7')
    ->dailyAt('04:20')
    ->withoutOverlapping()
    ->onOneServer()
    ->sentryMonitor();

// Schedule Horizon snapshots only if Horizon is installed
if (class_exists(Horizon::class) && class_exists(SnapshotCommand::class)) {
    Schedule::command('horizon:snapshot')
        ->everyFiveMinutes()
        ->onOneServer()
        ->withoutOverlapping()
        ->sentryMonitor();
}

// Prune failed_jobs older than 30 days to prevent unbounded growth
Schedule::command('queue:prune-failed --hours=720')
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();

// The activity log is the largest table. Change rows are kept 90 days and security rows a year.
Schedule::command('activity-log:prune --execute')
    ->dailyAt('03:10')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Finished batches are never read after the day they run; keep two weeks, drop stuck ones after 30 days.
Schedule::command('queue:prune-batches --hours=336 --unfinished=720 --cancelled=336')
    ->dailyAt('03:20')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// The database cache driver leaves expired rows behind until the same key is read again.
Schedule::command('cache:prune-expired')
    ->dailyAt('03:40')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Keep the notification feed bounded while retaining 30 days of completed history.
Schedule::command('notifications:maintain-history')
    ->hourly()
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Daily Digest email: each user's digest goes out once their local digest time passes.
Schedule::command('notifications:send-digests')
    ->everyFifteenMinutes()
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Monzo pays pot interest just after midnight on the 1st; infer it from the new snapshots on the 2nd.
Schedule::command('monzo:infer-interest --apply --since="-45 days"')
    ->monthlyOn(2, '06:00')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Check cookie expiry daily at 6am
Schedule::job(new CheckCookieExpiryJob)
    ->dailyAt('06:00')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Warn before GoCardless bank agreements expire
Schedule::job(new CheckGoCardlessConsentExpiry)
    ->dailyAt('07:00')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Refresh expiring cookies daily at 2am
Schedule::job(new RefreshExpiringCookies)
    ->dailyAt('02:00')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// Flint digest dispatcher (runs every 15 minutes to check for scheduled digest slots).
// Spark only owns the timing: when a user's slot is due it fires an outbound webhook
// (TriggerFlintDigestRoutineJob) asking the Claude Code Routine to run the digest
// skill. The routine writes the digest back via the create-flint-digest MCP tool,
// and NotifyOnDigestReadyTask sends the notification once that event lands.
Schedule::call(function () {
    $resolver = app(EffectiveTimezoneResolver::class);
    $flintSchedule = app(FlintScheduleService::class);

    // The id of the user's Oura sleep-score event for a local wake date, or null
    // if it hasn't been ingested yet. Used to gate the morning digest.
    $sleepScoreEventIdFor = fn (User $user, string $localDate): ?string => Event::query()
        ->where('service', 'oura')
        ->where('action', 'had_sleep_score')
        ->whereHas('integration', fn ($q) => $q->where('user_id', $user->id))
        ->where('event_metadata->day', $localDate)
        ->value('id');

    $users = User::query()->where(function ($query) {
        foreach (FlintScheduleSettings::ENABLED_KEYS as $key) {
            $query->orWhereNotNull("settings->flint->{$key}");
        }
    })->get();

    foreach ($users as $user) {
        $settings = $user->settings['flint'] ?? [];

        // Schedule against the user's effective (acknowledged travel) timezone.
        $tz = $resolver->timezoneFor($user);
        $now = $resolver->now($user);
        $today = $resolver->today($user)->toDateString();
        $morningTime = $flintSchedule->slot($user, 'morning_digest', $now);
        $eveningTime = $flintSchedule->slot($user, 'evening_digest', $now);
        $fallbackTime = $flintSchedule->morningFallback($user);

        // Evening digest: pure time gate at the configured evening slot.
        $eveningMarker = TriggerFlintDigestRoutineJob::markerKey($user->id, $today, 'evening');
        if (FlintScheduleSettings::enabled($settings, 'evening_digest_enabled')
            && $flintSchedule->occursOn($user, 'evening_digest', $now)
            && $now->gte(Carbon::parse($eveningTime, $tz)) && ! Cache::has($eveningMarker)) {
            dispatch(new TriggerFlintDigestRoutineJob($user, 'evening', $today, $tz, 'scheduled'))
                ->onQueue('flint');
        }

        // Morning digest: fire at the LATER of the morning slot and the Oura
        // sleep-score event, with a hard fallback cutoff if sleep never arrives.
        // (Low-latency firing when sleep lands after the slot is handled by
        // DispatchMorningDigestOnSleepScoreTask; this is the backstop.)
        $morningMarker = TriggerFlintDigestRoutineJob::markerKey($user->id, $today, 'morning');
        if (FlintScheduleSettings::enabled($settings, 'morning_digest_enabled')
            && $flintSchedule->occursOn($user, 'morning_digest', $now)
            && $now->gte(Carbon::parse($morningTime, $tz)) && ! Cache::has($morningMarker)) {
            $sleepEventId = $sleepScoreEventIdFor($user, $today);

            if ($sleepEventId !== null) {
                dispatch(new TriggerFlintDigestRoutineJob($user, 'morning', $today, $tz, 'scheduled', $sleepEventId))
                    ->onQueue('flint');
            } elseif ($now->gte(Carbon::parse($fallbackTime, $tz))) {
                dispatch(new TriggerFlintDigestRoutineJob($user, 'morning', $today, $tz, 'fallback'))
                    ->onQueue('flint');
            }
        }
    }
})
    ->everyFifteenMinutes()
    ->name('flint-digest-dispatcher')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();

// The once-daily Flint routines that aren't the digest: topic review, reading
// list, news roundup. Same shape as the digest dispatcher — Spark fires the
// webhook at the user's configured local slot and the routine does the work.
// A routine whose webhook URL is unset is a no-op (the job logs and returns).
Schedule::call(function () {
    $resolver = app(EffectiveTimezoneResolver::class);
    $flintSchedule = app(FlintScheduleService::class);

    $users = User::query()->where(function ($query) {
        foreach (FlintScheduleSettings::ENABLED_KEYS as $key) {
            $query->orWhereNotNull("settings->flint->{$key}");
        }
    })->get();

    foreach ($users as $user) {
        $settings = $user->settings['flint'] ?? [];
        $tz = $resolver->timezoneFor($user);
        $now = $resolver->now($user);
        $today = $resolver->today($user)->toDateString();

        foreach (['topics', 'reading_list', 'news_roundup', 'money_weekly', 'money_close'] as $routine) {
            if (! FlintScheduleSettings::enabled($settings, "{$routine}_enabled")) {
                continue;
            }
            $due = $flintSchedule->dueOccurrence($user, $routine, $now);
            if ($due === null) {
                continue;
            }
            $marker = TriggerFlintRoutineJob::markerKey($user->id, $today, $routine, $due['key']);

            if (! Cache::has($marker) && ! $flintSchedule->isRunning($user, $routine)) {
                dispatch(new TriggerFlintRoutineJob($user, $routine, $today, $tz, occurrence: $due['key']))->onQueue('flint');
            }
        }
    }
})
    ->everyFifteenMinutes()
    ->name('flint-routine-dispatcher')
    ->onOneServer()
    ->withoutOverlapping()
    ->sentryMonitor();
