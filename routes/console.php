<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('payments:reconcile')->everyMinute()->withoutOverlapping(10);
Schedule::command('orders:expire')->everyMinute()->withoutOverlapping(10);
