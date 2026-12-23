<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Food;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminDashboardController extends Controller
{


    /*
    |--------------------------------------------------------------------------
    | 👷 WORKERS LIST
    |--------------------------------------------------------------------------
    | Admin → workers they created
    | SuperAdmin → all workers
    */
    public function workers()
    {
        $user = auth()->user();

        $workers = User::where('role','worker')
            ->when($user->role === 'admin', function($q) use ($user){
                $q->where('created_by',$user->id);
            })
            ->select('id','name','email','sector','created_at')
            ->orderBy('sector')
            ->get();

        return response()->json($workers);
    }

    /*
    |--------------------------------------------------------------------------
    | 📊 WORKFORCE DISTRIBUTION
    |--------------------------------------------------------------------------
    | Returns count & percentage per sector
    | Perfect for Pie Chart visualization
    */
    public function workforceDistribution()
    {
        $user = auth()->user();

        $query = User::where('role','worker');

        if ($user->role === 'admin') {
            $query->where('created_by',$user->id);
        }

        $totalWorkers = $query->count();

        $sectors = $query
            ->select('sector', DB::raw('COUNT(*) as total'))
            ->groupBy('sector')
            ->orderByDesc('total')
            ->get();

        $distribution = $sectors->map(function ($sector) use ($totalWorkers) {
            return [
                'sector' => $sector->sector ?? 'Unassigned',
                'total' => $sector->total,
                'percentage' => $totalWorkers > 0
                    ? round(($sector->total / $totalWorkers) * 100, 2)
                    : 0,
            ];
        });

        return response()->json([
            'total_workers' => $totalWorkers,
            'distribution' => $distribution
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 👷 CREATE WORKER
    |--------------------------------------------------------------------------
    */
    public function createWorker(Request $request)
    {
        $request->validate([
            'name'=>'required|string|max:255',
            'email'=>'required|email|max:255|unique:users',
            'password'=>'required|string|min:8',
            'sector'=>'required|string|max:255'
        ]);

        $worker = User::create([
            'name'=>$request->name,
            'email'=>$request->email,
            'password'=>Hash::make($request->password),
            'role'=>'worker',
            'sector'=>$request->sector,
            'created_by'=>auth()->id()
        ]);

        return response()->json($worker,201);
    }

    /*
    |--------------------------------------------------------------------------
    | ✏ UPDATE WORKER
    |--------------------------------------------------------------------------
    */
    public function updateWorker(Request $request, User $user)
    {
        abort_if($user->role !== 'worker' || $user->created_by !== auth()->id(), 403);

        $data = $request->validate([
            'name'=>'sometimes|string|max:255',
            'email'=>'sometimes|email|max:255|unique:users,email,'.$user->id,
            'sector'=>'sometimes|string|max:255',
        ]);

        $user->update($data);

        return response()->json($user);
    }

    /*
    |--------------------------------------------------------------------------
    | ❌ DELETE WORKER
    |--------------------------------------------------------------------------
    */
    public function deleteWorker(User $user)
    {
        abort_if($user->role !== 'worker' || $user->created_by !== auth()->id(), 403);

        $user->delete();

        return response()->json(['message'=>'Worker removed']);
    }

    /*
    |--------------------------------------------------------------------------
    | 🍽 FOOD MANAGEMENT
    |--------------------------------------------------------------------------
    */



}
