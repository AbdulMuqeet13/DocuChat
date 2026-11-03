<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('insights:label-topics')->everyTenMinutes()->withoutOverlapping();

Schedule::command('demo:reset', ['--force'])
    ->dailyAt((string) config('demo.reset_time'))
    ->when(fn (): bool => (bool) config('demo.enabled'))
    ->withoutOverlapping()
    ->onOneServer();
