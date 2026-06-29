<?php

use App\Jobs\DispatchDuePromotionPostsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new DispatchDuePromotionPostsJob)->everyMinute();

Schedule::command('horizon:snapshot')->everyFiveMinutes();
