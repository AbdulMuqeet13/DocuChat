<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('insights:label-topics')->everyTenMinutes()->withoutOverlapping();
