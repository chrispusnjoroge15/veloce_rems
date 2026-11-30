<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('accounting:late-fees')->daily();
Schedule::command('accounting:depreciate')->monthlyOn(1, '01:00');


\Illuminate\Support\Facades\Schedule::command('crm:send-monthly-lease-reminders')
    ->monthlyOn(1, '09:00')
    ->withoutOverlapping();