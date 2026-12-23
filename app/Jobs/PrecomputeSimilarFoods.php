<?php

namespace App\Jobs;

use App\Models\Food;
use App\Services\FoodSimilarityService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PrecomputeSimilarFoods implements ShouldQueue
{
    use Queueable,Dispatchable, InteractsWithQueue, SerializesModels;

  public int $tries = 3;

    public function handle(FoodSimilarityService $foodSimilarityService): void
    {
        Food::chunk(50, function ($foods) use ($foodSimilarityService) {
            foreach ($foods as $food) {
                $foodSimilarityService->similar($food, 10);
            }
        });
    }
}
