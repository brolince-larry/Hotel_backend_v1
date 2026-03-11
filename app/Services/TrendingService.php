<?php
namespace App\Services;

use App\Models\Food;
use App\Models\FoodPopularityStat;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class TrendingService
{
public function updateWeekly(): void
{
$weekAgo = Carbon::now()->subDays(7);

$stats = FoodPopularityStat::where('date','>=',$weekAgo)
->selectRaw('food_id, SUM(quantity_sold) as total_sold')
->groupBy('food_id')
->get();

foreach ($stats as $stat) {
Food::where('id', $stat->food_id)
->update(['weekly_popularity' => $stat->total_sold]);
}

Cache::forget('trending_foods');
}

public function boostPopularity(int $foodId, int $qty): void
{
Food::where('id',$foodId)
->increment('popularity_score', $qty);
}

public function getTrending(int $limit = 10)
{
return Cache::remember(
'trending_foods',
now()->addMinutes(30),
fn() =>
Food::where('is_available', true)
->orderByDesc('weekly_popularity')
->orderByDesc('popularity_score')
->limit($limit)
->get()
);
}

public function todayHot(int $limit = 5)
{
return FoodPopularityStat::where('date', Carbon::today())
->with('food')
->orderByDesc('quantity_sold')
->limit($limit)
->get()
->pluck('food');
}
}
