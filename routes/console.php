<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('mortgage-rates:fetch', function () {
    $snapshot = app(\App\Services\MortgageRateService::class)->refresh();
    $this->info('Stored mortgage rates snapshot ' . $snapshot->id . ' with ' . count($snapshot->rates) . ' rates.');
})->purpose('Fetch today\'s mortgage rates from the Backlink Fish API and store a snapshot');

Schedule::command('mortgage-rates:fetch')
    ->dailyAt('20:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

// Schedule campaign auto-start (runs every minute)
Schedule::command('campaigns:start-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule autoresponder processing (runs every minute)
Schedule::command('autoresponders:process-due')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('automations:process-due')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule date-based automation triggers (birthday, anniversary, recurring schedules)
Schedule::command('automation:process-date-triggers')
    ->daily()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule bounce processing (runs every 5 minutes)
Schedule::command('email:process-bounces --all')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule reply processing (runs every 5 minutes)
Schedule::command('email:process-replies')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule update check (runs every 6 hours)
Schedule::command('updates:check')
    ->everySixHours()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule update install (DISABLED - causing storage bloat)
// Schedule::command('updates:install-if-available')
//     ->everyTenMinutes()
//     ->runInBackground();

// Persistent queue worker managed by Supervisor.

Schedule::command('subscriber-imports:process')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule cold-email outreach due-lead processing (runs every minute)
Schedule::command('outreach:process-due')
    ->everyMinute()
    ->withoutOverlapping(2) // 2 min auto-release; command now finishes in <1 sec
    ->runInBackground();

// Schedule UniBox IMAP inbox sync (runs every minute; honors unibox_sync_interval setting per account)
Schedule::command('unibox:sync-due')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Resume stalled campaigns (re-dispatch pending chunks for running campaigns with no progress)
Schedule::command('campaigns:resume-stalled --minutes=10')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Auto pause-resume campaigns to prevent stalling
Schedule::command('campaigns:auto-pause-resume --seconds=60')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Auto pause-resume email validation runs to keep large lists progressing
Schedule::command('email-validation:auto-pause-resume --run-seconds=180 --pause-seconds=10')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

Artisan::command('admin:create {email} {--first=Admin} {--last=User} {--password=} {--verify}', function () {
    $email = (string) $this->argument('email');
    $firstName = (string) $this->option('first');
    $lastName = (string) $this->option('last');
    $password = (string) ($this->option('password') ?: '');
    $verify = (bool) $this->option('verify');

    if ($password === '') {
        $password = $this->secret('Password');
    }

    if ($password === '' || strlen($password) < 8) {
        $this->error('Password is required and must be at least 8 characters.');

        return 1;
    }

    $adminGroup = \App\Models\UserGroup::firstOrCreate(
        ['name' => 'admin'],
        [
            'description' => 'System administrators',
            'permissions' => ['*'],
            'is_system' => true,
        ]
    );

    $user = \App\Models\User::withTrashed()->where('email', $email)->first();
    if ($user) {
        if ($user->trashed()) {
            $user->restore();
        }

        $user->update([
            'first_name' => $firstName ?: $user->first_name,
            'last_name' => $lastName ?: $user->last_name,
            'password' => \Illuminate\Support\Facades\Hash::make($password),
            'status' => 'active',
        ]);
    } else {
        $user = \App\Models\User::create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password' => \Illuminate\Support\Facades\Hash::make($password),
            'timezone' => 'UTC',
            'language' => 'en',
            'status' => 'active',
        ]);
    }

    $user->userGroups()->syncWithoutDetaching([$adminGroup->id]);

    if ($verify && $user->email_verified_at === null) {
        $user->forceFill(['email_verified_at' => now()])->save();
    }

    $this->info("Admin user ready: {$user->email}");
    $this->line("User ID: {$user->id}");
    $this->line("Admin group ID: {$adminGroup->id}");

    return 0;
})->purpose('Create/update an admin user and attach them to the admin user group');
