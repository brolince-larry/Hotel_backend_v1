<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 👑 ADMIN MANAGEMENT
    |--------------------------------------------------------------------------
    */

    // List all admins
    public function admins()
    {
        return response()->json(
            User::where('role','admin')->latest()->get()
        );
    }

    // Search admins by name
    public function searchAdmin(Request $request)
    {
        $search = $request->query('query','');

        return response()->json(
            User::where('role','admin')
                ->where('name','LIKE', "%{$search}%")
                ->get()
        );
    }

    // Create a new admin
    public function storeAdmin(Request $request)
    {
        $request->validate([
            'name'=>'required|string|max:255',
            'email'=>'required|email|max:255|unique:users',
            'password'=>'required|string|min:8|confirmed',
        ]);

        $admin = User::create([
            'name'=>$request->name,
            'email'=>$request->email,
            'password'=>Hash::make($request->password),
            'role'=>'admin'
        ]);

        return response()->json($admin, 201);
    }

    // Update admin
    public function updateAdmin(Request $request, User $user)
    {
        abort_if($user->role !== 'admin', 403,'Unauthorized');

        $data = $request->validate([
            'name'=>'sometimes|string|max:255',
            'email'=>'sometimes|email|max:255|unique:users,email,'.$user->id,
            'password'=>'nullable|string|min:8',
        ]);

        $user->update(collect($data)->only('name','email')->all());

        if(!empty($data['password'])){
            $user->update(['password'=>Hash::make($data['password'])]);
            $user->tokens()->delete();
        }

        return response()->json($user);
    }

    // Delete admin
    public function destroyAdmin(User $user)
    {
        abort_if($user->role !== 'admin',403,'Unauthorized');

        $user->delete();

        return response()->json(['message'=>'Admin deleted successfully']);
    }

    /*
    |--------------------------------------------------------------------------
    | 👷 WORKER MANAGEMENT
    |--------------------------------------------------------------------------
    */

    // List all workers (paginated)
    public function workers()
    {
        return response()->json(
            User::where('role','worker')
                ->select('id','name','email','sector','created_at')
                ->orderBy('sector')
                ->paginate(20)
        );
    }

    // Search worker by name/email/sector
    public function searchWorker(Request $request)
    {
        $query = $request->query('query','');

        return response()->json(
            User::where('role','worker')
                ->where(function($q) use ($query){
                    $q->where('name','LIKE',"%{$query}%")
                        ->orWhere('email','LIKE',"%{$query}%")
                        ->orWhere('sector','LIKE',"%{$query}%");
                })
                ->orderBy('sector')
                ->paginate(20)
        );
    }

    // Update worker sector
    public function updateWorker(Request $request, User $user)
    {
        abort_if($user->role !== 'worker',403);

        $request->validate([
            'sector'=>'nullable|string|max:255'
        ]);

        $user->update($request->only('sector'));

        return response()->json($user);
    }

    /*
    |--------------------------------------------------------------------------
    | 📊 ANALYTICS & DASHBOARD
    |--------------------------------------------------------------------------
    */

    // Worker sector distribution (for Pie/Donut charts)
    public function sectorDistribution()
    {
        $total = User::where('role','worker')->count();

        $data = User::where('role','worker')
            ->select('sector', DB::raw('COUNT(*) as total'))
            ->groupBy('sector')
            ->get()
            ->map(function($item) use ($total){
                $item->percentage = $total > 0 ? round(($item->total/$total)*100,2):0;
                return $item;
            });

        return response()->json($data);
    }

    // Workforce growth (daily count for line chart)
    public function workforceGrowth()
    {
        return response()->json(
            User::where('role','worker')
                ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date')
                ->get()
        );
    }

    // Most active workers (leaderboard)
    public function mostActiveWorkers()
    {
        return response()->json(
            ActivityLog::select('user_id', DB::raw('COUNT(*) as actions'))
                ->groupBy('user_id')
                ->orderByDesc('actions')
                ->with('user:id,name,sector')
                ->limit(10)
                ->get()
        );
    }

    // Cashier performance overview
    public function cashierPerformance()
    {
        $workers = User::where('role','worker')
            ->where('sector','cashier')
            ->get();

        $data = $workers->map(function($w){
            $totalOrders = Order::where('handled_by',$w->id)->count();
            $totalCash = Order::where('handled_by',$w->id)
                ->where('payment_status','paid')
                ->sum('total_price');

            return [
                'worker_id'=>$w->id,
                'name'=>$w->name,
                'total_orders'=>$totalOrders,
                'total_cash'=>$totalCash
            ];
        });

        return response()->json($data);
    }

    // Cashier today performance
    public function cashierToday()
    {
        $workers = User::where('role','worker')
            ->where('sector','cashier')
            ->get();

        $data = $workers->map(function($w){
            $totalOrders = Order::where('handled_by',$w->id)
                ->whereDate('created_at',today())
                ->count();

            $totalCash = Order::where('handled_by',$w->id)
                ->whereDate('created_at',today())
                ->where('payment_status','paid')
                ->sum('total_price');

            return [
                'worker_id'=>$w->id,
                'name'=>$w->name,
                'today_orders'=>$totalOrders,
                'today_cash'=>$totalCash
            ];
        });

        return response()->json($data);
    }
}
