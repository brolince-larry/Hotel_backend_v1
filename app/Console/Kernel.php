<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;

class Kernel
{
    protected function schedule(Schedule $schedule)
    {
        // Daily trending recomputation
        $schedule->job(new \App\Jobs\ComputeTrendingFoods)->dailyAt('01:00');

        // Precompute food similarity nightly
        $schedule->job(new \App\Jobs\PrecomputeSimilarFoods)->dailyAt('02:00');

        // Cleanup & update popularity stats
        $schedule->job(new \App\Jobs\UpdatePopularityStats)->dailyAt('03:00');
    }

}
