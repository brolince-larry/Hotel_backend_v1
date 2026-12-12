<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;

class SuperAdminController extends Controller
{


    public function admins(): JsonResponse
    {
        // Only select needed columns for faster memory hydration
        return response()->json(
            User::where('role', 'admin')->select('id', 'name', 'email', 'created_at')->latest()->get()
        );
    }

    public function searchAdmin(Request $request): JsonResponse
    {
        $search = $request->query('query', '');

        return response()->json(
            User::where('role', 'admin')
                ->where('name', 'LIKE', "%{$search}%")
                ->select('id', 'name', 'email')
                ->get()
        );
    }

    public function storeAdmin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
        ]);

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin'
        ]);

        return response()->json($admin, 201);
    }

    public function updateAdmin(Request $request, User $user): JsonResponse
    {
        abort_if($user->role !== 'superadmin', 403, 'Unauthorized');

        $user->update($request->only('name', 'email'));

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        return response()->json($user);
    }

    public function destroyAdmin(User $user): JsonResponse
    {
        abort_if($user->role !== 'superadmin', 403, 'Unauthorized');
        $user->delete();
        return response()->json(['message' => 'Admin deleted successfully']);
    }

    /**
     * 👷 WORKER MANAGEMENT
     */

    public function workers(): JsonResponse
    {
        return response()->json(
            User::where('role', 'worker')
                ->select('id', 'name', 'email', 'sector', 'created_at')
                ->orderBy('sector')
                ->paginate(20)
        );
    }

    public function searchWorker(Request $request): JsonResponse
    {
        $query = $request->query('query', '');

        return response()->json(
            User::where('role', 'worker')
                ->where(function ($q) use ($query) {
                    $q->where('name', 'LIKE', "%{$query}%")
                        ->orWhere('email', 'LIKE', "%{$query}%")
                        ->orWhere('sector', 'LIKE', "%{$query}%");

                })
                ->select('id', 'name', 'email', 'sector', 'created_at')
                ->orderBy('sector')
                ->paginate(20)
        );
    }

    public function updateWorker(Request $request, User $user): JsonResponse
    {
        abort_if($user->role !== 'worker', 403);
        $user->update($request->validate(['sector' => 'nullable|string|max:255']));
        return response()->json($user);
    }

    /**
     * 📊 ANALYTICS & DASHBOARD
     */

    public function sectorDistribution(): JsonResponse
    {
        $data = User::where('role', 'worker')
            ->select('sector', DB::raw('count(*) as total'))
            ->groupBy('sector')
            ->get();

        $totalCount = $data->sum('total');

        $data->transform(function ($item) use ($totalCount) {
            $item->percentage = $totalCount > 0 ? round(($item->total / $totalCount) * 100, 2) : 0;
            return $item;
        });

        return response()->json($data);
    }

    public function workforceGrowth(): JsonResponse
    {
        // Using DATE() for grouping, ensure created_at is indexed for large datasets
        return response()->json(
            User::where('role', 'worker')
                ->selectRaw('DATE(created_at) as date, count(*) as total')
                ->groupBy('date')
                ->orderBy('date')
                ->get()
        );
    }

    public function mostActiveWorkers(): JsonResponse
    {
        return response()->json(
            ActivityLog::select('user_id', DB::raw('count(*) as actions'))
                ->with('user:id,name,sector') // Eager load user to avoid N+1
                ->groupBy('user_id')
                ->orderByDesc('actions')
                ->limit(10)
                ->get()
        );
    }

    /**
     * 💰 PERFORMANCE OPTIMIZED
     * Replaced loop-based queries with a single Join/Group By query
     */
    public function cashierPerformance(): JsonResponse
    {
        $performance = User::where('users.role', 'worker')
            ->where('users.sector', 'cashier')
            ->leftJoin('orders', 'users.id', '=', 'orders.handled_by')
            ->select(
                'users.id as worker_id',
                'users.name',
                DB::raw('count(orders.id) as total_orders'),
                DB::raw('sum(CASE WHEN orders.payment_status = "paid" THEN orders.total_price ELSE 0 END) as total_cash')
            )
            ->groupBy('users.id', 'users.name')
            ->get();

        return response()->json($performance);
    }

    public function cashierToday(): JsonResponse
    {
        $today = now()->toDateString();

        $performance = User::where('users.role', 'worker')
            ->where('users.sector', 'cashier')
            ->leftJoin('orders', function ($join) use ($today) {
                $join->on('users.id', '=', 'orders.handled_by')
                    ->whereDate('orders.created_at', $today);
            })
            ->select(
                'users.id as worker_id',
                'users.name',
                DB::raw('count(orders.id) as today_orders'),
                DB::raw('sum(CASE WHEN orders.payment_status = "paid" THEN orders.total_price ELSE 0 END) as today_cash')
            )
            ->groupBy('users.id', 'users.name')
            ->get();

        return response()->json($performance);
    }
    /**
     * 📅 YEARLY REVENUE & MONTHLY TRENDS
     * Provides data for the Line Graph
     */
    public function yearlyRevenueTrend(): JsonResponse
    {
        $year = now()->year;

        $monthlyData = DB::table('payments')
            ->whereYear('paid_at', $year)
            ->where('status', 'paid')
            ->selectRaw('
                MONTH(paid_at) as month,
                SUM(amount) as total
            ')
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Initialize all 12 months with 0 to ensure the graph isn't "broken"
        $formatted = collect(range(1, 12))->map(function ($month) use ($monthlyData) {
            $found = $monthlyData->firstWhere('month', $month);
            return [
                'month' => date('M', mktime(0, 0, 0, $month, 1)),
                'total' => $found ? (float)$found->total : 0
            ];
        });

        return response()->json([
            'year' => $year,
            'total_yearly_revenue' => $formatted->sum('total'),
            'months' => $formatted
        ]);
    }


    public function paymentMethodAnalytics(): JsonResponse
    {
        $totalRevenue = DB::table('payments')
            ->where('status', 'paid')
            ->sum('amount');

        $methods = DB::table('payments')
            ->where('status', 'paid')
            ->select('method', DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->get()
            ->map(function ($item) use ($totalRevenue) {
                return [
                    'method' => $item->method,
                    'amount' => (float)$item->total,
                    'percentage' => $totalRevenue > 0 ? round(($item->total / $totalRevenue) * 100, 2) : 0
                ];
            });

        return response()->json([
            'total_revenue' => $totalRevenue,
            'distribution' => $methods
        ]);
    }
}
