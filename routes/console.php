<?php

use App\Models\User;
use App\Services\AuditLog;
use App\Services\Lifecycle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('simplesign:make-admin {email} {--name=} {--password=}', function (string $email) {
    $email = mb_strtolower(trim($email));
    $user = User::where('email', $email)->first();
    if (! $user) {
        $password = $this->option('password') ?: Str::password(16, symbols: false);
        $user = User::create(['name' => $this->option('name') ?: Str::before($email, '@'), 'email' => $email, 'password' => $password]);
        $this->info("Created {$email} with password: {$password}");
    }
    $user->forceFill(['is_admin' => true, 'status' => 'active'])->save();
    $this->info("{$email} is now an admin.");
})->purpose('Create or promote a TayonSign admin');

Artisan::command('simplesign:reminders', fn (Lifecycle $l) => $this->info('reminders sent: '.$l->sendReminders()))->purpose('Email due signing reminders');
Artisan::command('simplesign:expire', fn (Lifecycle $l) => $this->info('expired: '.$l->expire()))->purpose('Expire envelopes past their date');
Artisan::command('simplesign:finalize-watchdog', fn (Lifecycle $l) => $this->info('re-queued: '.$l->finalizeWatchdog()))->purpose('Retry stuck finalizations');
Artisan::command('simplesign:retention', fn (Lifecycle $l) => $this->info(json_encode($l->retention())))->purpose('Retention notices and due purges (never silent)');
Artisan::command('simplesign:checkpoint {day?}', function (AuditLog $a, ?string $day = null) {
    $cp = $a->checkpoint(\Illuminate\Support\Carbon::parse($day ?? 'yesterday', 'UTC'));
    $this->info($cp ? "{$cp->day->toDateString()} {$cp->events} events {$cp->digest}" : 'already checkpointed');
})->purpose('Write the daily audit checkpoint digest');
Artisan::command('simplesign:verify-chains', function (AuditLog $a) {
    $bad = 0;
    foreach (\App\Models\Envelope::cursor() as $e) {
        $r = $a->verify($e);
        if (! $r['ok'] && $r['events'] > 0) {
            $bad++;
            $this->error("{$e->uuid}: broken at seq {$r['broken_at']}");
        }
    }
    $this->info($bad ? "$bad broken chain(s)" : 'all audit chains intact');

    return $bad ? 1 : 0;
})->purpose('Recompute every envelope audit chain');

Schedule::command('simplesign:reminders')->hourly()->withoutOverlapping();
Schedule::command('simplesign:expire')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('simplesign:finalize-watchdog')->everyTenMinutes()->withoutOverlapping();
Schedule::command('simplesign:retention')->dailyAt('04:10')->withoutOverlapping();
Schedule::command('simplesign:checkpoint')->dailyAt('00:20');
Schedule::command('simplesign:verify-chains')->weeklyOn(0, '05:00');
Schedule::command('queue:prune-failed --hours=720')->daily();
