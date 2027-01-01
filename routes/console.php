<?php

use Illuminate\Support\Facades\Schedule;

/*
 * En hosting compartido no hay procesos permanentes: el cron ejecuta schedule:run
 * cada minuto y desde aquí se atienden los correos en cola.
 */
Schedule::command('queue:work --stop-when-empty --tries=4 --backoff=60,600,3600 --max-time=50')->everyMinute()->withoutOverlapping(5);

Schedule::command('academia:close-exams')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('academia:reconcile-payments')->everyFifteenMinutes()->withoutOverlapping(30);
Schedule::command('academia:expire-orders')->dailyAt('01:10');
Schedule::command('academia:deadline-alerts')->dailyAt('07:10');

Schedule::command('queue:prune-failed --hours=720')->dailyAt('01:20');
Schedule::command('auth:clear-resets users')->dailyAt('01:25');
Schedule::command('auth:clear-resets invitations')->dailyAt('01:30');
Schedule::command('academia:backup')->dailyAt('02:10');
Schedule::command('backup:clean')->dailyAt('03:10');
Schedule::command('backup:monitor')->dailyAt('08:10');
