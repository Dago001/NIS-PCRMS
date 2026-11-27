<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('custody:check-overdue')->dailyAt('08:00');
Schedule::command('audit:verify')->dailyAt('02:00');
