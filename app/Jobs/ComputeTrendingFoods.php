<?php

namespace App\Jobs;

use App\Services\TrendingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ComputeTrendingFoods implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue,SerializesModels;

   public int $tries = 3;
    public function handle(TrendingService $trendingService): void
    {
        $trendingService->updateWeekly();
    }
}
