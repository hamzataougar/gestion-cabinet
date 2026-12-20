<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reminders:dispatch')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
