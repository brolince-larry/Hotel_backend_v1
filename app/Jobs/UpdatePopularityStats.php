<?php

namespace App\Jobs;

use App\Models\Food;
use App\Models\FoodPopularityStat;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdatePopularityStats implements ShouldQueue
{
    use Queueable, Queueable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries= 3;

    public function handle(): void
    {
        $today =Carbon::today();
        FoodPopularityStat::where('date','<',$today)->delete();
        Food::chunk(50,function($foods){
            foreach ($foods as $food){
                $food->update(['weekly_popularity'=>FoodPopularityStat::where('food_id', $food->id)
                ->where('date','=>',now()->subDays(7))
                ->sum('quantity_sold')]);
            }
        });
    }
}
