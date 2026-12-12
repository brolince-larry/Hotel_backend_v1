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
    protected array $foodSelect = [
        'id', 'name', 'slug', 'price', 'original_price',
        'image_path', 'category_id', 'is_available',
        'stock_quantity', 'weekly_popularity', 'description'
    ];

    public function __construct(
        protected RecommendationService     $recommendationService,
        protected FoodCategorizationService $categorizationService
    )
    {
    }

    public function index(Request $request)
    {
        $query = Food::query()
            ->select($this->foodSelect)
            ->with('category:id,name,slug')
            ->where('is_available', true);

        if ($request->filled('search')) {
            $term = $request->search;

            if (strlen($term) < 3) {
                return response()->json([
                    'current_page' => 1,
                    'data' => [],
                    'total' => 0
                ]);
            }

            $query->where(function ($sub) use ($term) {
                $sub->where('name', 'LIKE', "%{$term}%")
                    ->orWhere('description', 'LIKE', "%{$term}%");
            });

            return $query->latest()->paginate(24);
        }

        $query->when($request->filled('category') && $request->category !== 'all', function ($q) use ($request) {
            return $q->whereHas('category', function ($cat) {
                $cat->where('slug', $request->category);
            });
        });

        return $query->latest()->paginate(24);
    }

    public function foods(Request $request)
    {
        try {
            $query = Food::with('category');

            // 1. Wrap search in a grouped where clause to prevent it from
            // interfering with other filters like 'status'
            if ($request->filled('query')) {
                $searchTerm = $request->query('query');
                $query->where(function($q) use ($searchTerm) {
                    $q->where('name', 'LIKE', "%{$searchTerm}%")
                        ->orWhereHas('category', function ($catQuery) use ($searchTerm) {
                            $catQuery->where('name', 'LIKE', "%{$searchTerm}%");
                        });
                });
            }

            // 2. Handle Availability Filter
            if ($request->filled('status')) {
                if ($request->status === 'available') {
                    $query->where('is_available', true);
                } elseif ($request->status === 'out_of_stock') {
                    $query->where('is_available', false);
                }
            }

            // 3. Paginate and append query strings to the pagination links
            // This ensures that when you click page 2, the 'query' and 'status' stay in the URL
            $foods = $query->latest()->paginate(10)->withQueryString();

            return response()->json([
                'success' => true,
                'data' => $foods->items(),
                'meta' => [
                    'current_page' => $foods->currentPage(),
                    'last_page' => $foods->lastPage(),
                    'total' => $foods->total(),
                    'per_page' => $foods->perPage(),
                    'next_page_url' => $foods->nextPageUrl(),
                    'prev_page_url' => $foods->previousPageUrl(),
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching inventory',
                'error' => $e->getMessage()
            ], 500);
        }
    }

public
function byCategory($idOrSlug)
{
    $category = Category::where('id', $idOrSlug)
        ->orWhere('slug', $idOrSlug)
        ->firstOrFail();

    return Food::where('category_id', $category->id)
        ->select($this->foodSelect)
        ->with('category:id,name,slug')
        ->where('is_available', true)
        ->latest()
        ->paginate(24);
}

public
function searchFoods(Request $request)
{
    $term = $request->query('query');

    if (!$term || strlen($term) < 2) {
        return response()->json([]);
    }
    return Food::select($this->foodSelect)
        ->with('category:id,name,slug')
        ->where('is_available', true)
        ->where(function ($q) use ($term) {
            $q->where('name', 'LIKE', "%{$term}%")
                ->orWhere('description', 'LIKE', "%{$term}%");
        })
        ->limit(10)
        ->get();
}

public
function trending()
{
    return Cache::remember('foods_trending', 600, function () {
        return Food::select($this->foodSelect)
            ->where('is_available', true)
            ->where('weekly_popularity', '>', 0)
            ->orderBy('weekly_popularity', 'desc')
            ->limit(12)
            ->get();
    });
}

public
function similar($id)
{
    $food = Food::findOrFail($id);

    return Food::select($this->foodSelect)
        ->where('category_id', $food->category_id)
        ->where('id', '!=', $food->id)
        ->where('is_available', true)
        ->limit(5)
        ->get();
}

public
function lowStock()
{
    return Food::select('id', 'name', 'stock_quantity', 'image_path')
        ->where('stock_quantity', '<', 10)
        ->orderBy('stock_quantity', 'asc')
        ->get();
}

public
function show($id)
{
    $food = Food::with(['category', 'ingredients'])->findOrFail($id);
    $food->increment('weekly_popularity');

    return response()->json([
        'food' => $food,
        'similar' => $this->similar($id),
        'upsell' => $this->recommendationService->upsell(4),
    ]);
}
    public function store(Request $request)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'is_available' => 'boolean',
            // Added heic and heif for iPhone support
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,heic,heif|max:2048',
        ];

        $messages = [
            'image.max' => 'The image is too large (Max 2MB). For iPhone photos, try reducing the quality or using WebP.',
            'image.mimes' => 'Unsupported format. We support JPG, PNG, WebP, and iPhone HEIC/HEIF.',
        ];

        $validated = $request->validate($rules, $messages);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('foods', 'public');
            $validated['image_path'] = Storage::url($path);
        }

        $validated['slug'] = Str::slug($validated['name']) . '-' . rand(100, 999);

        $food = Food::create($validated);

        if (!$request->filled('category_id')) {
            $this->categorizationService->categorize($food);
        }

        return response()->json([
            'success' => true,
            'data' => $food->load('category')
        ], 201);
    }
    public function update(Request $request, $id)
    {
        $food = Food::findOrFail($id);

        $rules = [
            'name' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|nullable|exists:categories,id',
            'price' => 'sometimes|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'sometimes|integer|min:0',
            'description' => 'nullable|string',
            'is_available' => 'boolean',
            // Added heic and heif for iPhone support
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,heic,heif|max:2048',
        ];

        $messages = [
            'image.max' => 'The image is too large (Max 2MB).',
            'image.mimes' => 'Please upload a standard image or an iPhone photo (HEIC).',
        ];

        $validated = $request->validate($rules, $messages);

        if ($request->hasFile('image')) {
            // Delete old image if it exists
            if ($food->image_path && !str_contains($food->image_path, 'placeholder')) {
                $oldPath = str_replace('/storage/', '', $food->image_path);
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('image')->store('foods', 'public');
            $validated['image_path'] = Storage::url($path);
        }

        $food->update($validated);

        if (!$request->filled('category_id') && ($request->has('name') || $request->has('description'))) {
            $this->categorizationService->categorize($food);
        }

        return response()->json([
            'success' => true,
            'data' => $food->load('category')
        ]);
    }
    public function destroy($id)
    {
        $food = Food::findOrFail($id);

        // Clean up image file
        if ($food->image_path && !str_contains($food->image_path, 'placeholder')) {
            $oldPath = str_replace('/storage/', '', $food->image_path);
            Storage::disk('public')->delete($oldPath);
        }

        $food->delete();
        return response()->json(['success' => true]);
    }

public
function categories()
{
    return Cache::remember('active_categories', 3600, fn() => Category::where('is_active', true)->select('id', 'name', 'slug')->get()
    );
}
}
