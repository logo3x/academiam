<?php

use Illuminate\Support\Facades\Schedule;

/*
 * En hosting compartido no hay procesos permanentes: el cron ejecuta schedule:run
 * cada minuto y desde aquí se atienden los correos en cola.
 */
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping(5);

Schedule::command('academia:close-exams')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('academia:reconcile-payments')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('academia:expire-orders')->dailyAt('01:10');
Schedule::command('academia:deadline-alerts')->dailyAt('07:10');

Schedule::command('academia:backup')->dailyAt('02:10');
Schedule::command('backup:clean')->dailyAt('03:10');
Schedule::command('backup:monitor')->dailyAt('08:10');
