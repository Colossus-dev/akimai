<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('akimai:mark-overdue')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('akimai:remind')->dailyAt('08:30')->onOneServer();
Schedule::command('akimai:score-risk')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('horizon:snapshot')->everyFiveMinutes();
