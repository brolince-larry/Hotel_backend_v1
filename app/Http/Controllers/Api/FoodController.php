<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\Category;
use App\Services\RecommendationService;
use App\Services\FoodCategorizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FoodController extends Controller
{
    public function __construct(
        protected RecommendationService $recommendationService,
        protected FoodCategorizationService $categorizationService
    ) {}

    /** List foods */
    public function index(Request $request)
    {
        $query = Food::available()
            ->select('id','name','price','image_path','category_id')
            ->with('category');

        // Category filter
        if ($request->category) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Search filter
        if ($request->search) {
            $term = $request->search;

            $query->where(function ($q) use ($term) {
                $q->where('name', 'LIKE', "%{$term}%")
                    ->orWhere('description', 'LIKE', "%{$term}%")
                    ->orWhereHas('category', function ($cat) use ($term) {
                        $cat->where('name', 'LIKE', "%{$term}%");
                    });
            });
        }

        return $query->latest()->paginate(20);
    }

    /** Foods by category (id OR slug) */
    public function byCategory($category)
    {

        $category = Category::where('id', $category)
            ->orWhere('slug', $category)
            ->firstOrFail();

        if (!$category){
            return response()->json([
                'data'=>[],
                'message' => 'Category not found'
            ]);
        }

        return Food::available()
            ->where('category_id', $category->id)
            ->select('id','name','price','image_path','category_id')
            ->with('category')
            ->paginate(20);
    }

    /** Trending foods */
    public function trending()
    {
        return $this->recommendationService->trending(12);
    }

    /** Show single food + recommendations */
    public function show($id)
    {
        $food = Food::with(['category','ingredients'])
            ->findOrFail($id);

        return [
            'food' => $food,
            'similar' => $this->recommendationService->forFood($food, 5),
            'upsell' => $this->recommendationService->upsell(4),
        ];
    }

    /** Search foods */
    public function searchFoods(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:1'
        ]);

        $term = $request->input('query');

        return Food::available()
            ->select('id','name','price','image_path','category_id')
            ->with('category')
            ->whereFullText(['name','description'], $term)
            ->limit(20)
            ->get();
    }

    /** Similar foods */
    public function similar($id)
    {
        $food = Food::with('ingredients')->findOrFail($id);

        return $this->recommendationService->forFood($food, 5);
    }

    /** Create food */
    public function foods(Request $request)
    {
        $query = $request->query('query');

        return Cache::remember("inventory_search_{$query}_page_" . $request->get('page', 1), 600, function() use ($query) {
            return Food::query()
                ->with('category:id,name')
                // Search Logic: Name OR Category Name
                ->when($query, function ($q) use ($query) {
                    $q->where(function($sub) use ($query) {
                        $sub->where('name', 'LIKE', "%{$query}%")
                            ->orWhereHas('category', function($cat) use ($query) {
                                $cat->where('name', 'LIKE', "%{$query}%");
                            });
                    });
                })
                ->select('id', 'name', 'category_id', 'price', 'original_price', 'stock_quantity', 'image_path')
                ->orderBy('stock_quantity', 'asc')
                ->paginate(20);
        });
    }

    /** * Create New Food
     * This matches: POST /api/admin/foods
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'is_available' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        // Generate slug and default availability
        $validated['slug'] = Str::slug($validated['name']);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('foods', 'public');
            $validated['image_path'] = asset('storage/' . $path);
        }

        $food = Food::create($validated);

        // Run your auto-categorization service
        $this->categorizationService->categorize($food);

        Cache::flush();

        return response()->json($food->fresh()->load('category'), 201);
    }


    public function update(Request $request, $id)
    {
        $food = Food::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'sometimes|integer|min:0',
            'description' => 'nullable|string',
            'is_available' => 'sometimes|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        if ($request->has('name')) {
            $validated['slug'] = Str::slug($request->name);
        }

        if ($request->hasFile('image')) {
            if ($food->image_path) {
                // Extract the relative path to delete from disk
                $oldPath = str_replace(asset('storage/'), '', $food->image_path);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('image')->store('foods', 'public');
            $validated['image_path'] = asset('storage/' . $path);
        }

        $food->update($validated);

        $this->categorizationService->categorize($food);
        Cache::flush();

        return response()->json($food->load('category'));
    }

    /** Delete food */
    public function destroy($id)
    {
        $food = Food::findOrFail($id);
        $food->delete();

        Cache::forget("food_similarity_{$food->id}");
        Cache::forget('recommend_trending');

        return response()->json(['message'=>'Deleted']);
    }
    public function categories()
    {
        return Category::where('is_active', true)
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();
    }

    /** Low stock foods */
    public function lowStock()
    {
        return Food::lowStock()
            ->select('id','name','stock_quantity')
            ->orderBy('stock_quantity')
            ->paginate(20);
    }
}
