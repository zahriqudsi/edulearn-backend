<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Institution;
use App\Models\SubscriptionPlan;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminController extends Controller
{
    public function getStats() {
        return \Cache::remember('admin_stats', 300, function () {
            $revenue = 0;
            try {
                $revenue = Institution::join('subscription_plans', 'institutions.subscription_plan_id', '=', 'subscription_plans.id')
                                ->sum('subscription_plans.price');
            } catch (\Exception $e) {
                \Log::error("Revenue calculation error: " . $e->getMessage());
            }

            return [
                'total_students' => User::where('role', 'Student')->count(),
                'total_teachers' => User::where('role', 'Teacher')->count(),
                'total_courses' => \App\Models\Course::count(),
                'active_institutions' => Institution::where('status', 'Active')->count(),
                'revenue' => (float) $revenue
            ];
        });
    }

    public function getAnalytics() {
        // Growth analysis (last 6 months)
        $growth = User::select(
            DB::raw('count(*) as count'),
            DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month")
        )
        ->groupBy('month')
        ->orderBy('month', 'desc')
        ->limit(6)
        ->get();

        // category distribution
        $categories = \App\Models\Course::select('category', DB::raw('count(*) as count'))
            ->groupBy('category')
            ->get();

        return response()->json([
            'growth_trends' => $growth,
            'category_distribution' => $categories,
            'recent_enrollments' => \App\Models\Enrollment::with(['user', 'course'])->latest()->limit(10)->get()
        ]);
    }

    public function getUsers(Request $request) {
        $query = User::with('institution');

        if ($request->has('q')) {
            $search = $request->q;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        return response()->json($query->paginate($request->limit ?? 20));
    }

    public function storeUser(Request $request) {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:Admin,Manager,Teacher,Student',
            'institution_id' => 'nullable|exists:institutions,id',
            'status' => 'nullable|in:Active,Suspended,Pending'
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
            'role' => $data['role'],
            'institution_id' => $data['institution_id'] ?? null,
            'status' => $data['status'] ?? 'Active',
        ]);

        return response()->json([
            'message' => 'User created successfully.',
            'user' => $user->load('institution')
        ], 201);
    }

    public function updateUser(Request $request, $id) {
        $user = User::findOrFail($id);
        
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $id,
            'role' => 'sometimes|required|in:Admin,Manager,Teacher,Student',
            'institution_id' => 'nullable|exists:institutions,id',
            'status' => 'sometimes|required|in:Active,Suspended,Pending'
        ]);

        if (isset($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        }

        $user->update($data);

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $user->load('institution')
        ]);
    }

    public function destroyUser($id) {
        $user = User::findOrFail($id);
        
        // Prevent self-deletion if the user is deleting their own account via admin panel
        if (auth()->id() == $user->id) {
            return response()->json(['message' => 'Cannot delete your own admin account.'], 403);
        }

        $user->delete();
        return response()->json(['message' => 'User deleted successfully.']);
    }

    public function updateUserStatus(Request $request, $id) {
        $request->validate([
            'status' => 'required|in:Active,Suspended,Pending',
            'institution_id' => 'nullable|exists:institutions,id'
        ]);

        $user = User::findOrFail($id);
        $user->status = $request->status;
        if ($request->has('institution_id')) {
            $user->institution_id = $request->institution_id;
        }
        $user->save();

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $user
        ]);
    }

    public function getInstitutions(Request $request) {
        $query = Institution::with('subscriptionPlan');

        if ($request->has('q')) {
            $search = $request->q;
            $query->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('linking_code', 'LIKE', "%{$search}%");
        }

        return response()->json($query->paginate($request->limit ?? 20));
    }

    public function updateInstitutionStatus(Request $request, $id) {
        $request->validate(['status' => 'required|in:Active,Maintenance,Archived']);
        $inst = Institution::findOrFail($id);
        $inst->status = $request->status;
        $inst->save();
        return response()->json($inst);
    }

    public function storeInstitution(Request $request) {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:institutions',
            'status' => 'required|in:Active,Maintenance,Archived',
            'linking_code' => 'required|string|unique:institutions|max:20',
            'active_students_count' => 'nullable|integer',
            'subscription_plan_id' => 'nullable|exists:subscription_plans,id'
        ]);

        $inst = Institution::create($data);
        return response()->json([
            'message' => 'Institution created successfully.',
            'institution' => $inst
        ], 201);
    }

    public function updateInstitution(Request $request, $id) {
        $inst = Institution::findOrFail($id);
        
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:institutions,name,' . $id,
            'status' => 'sometimes|required|in:Active,Maintenance,Archived',
            'linking_code' => 'sometimes|required|string|max:20|unique:institutions,linking_code,' . $id,
            'active_students_count' => 'nullable|integer',
            'subscription_plan_id' => 'sometimes|nullable|exists:subscription_plans,id'
        ]);

        $inst->update($data);
        return response()->json([
            'message' => 'Institution updated successfully.',
            'institution' => $inst
        ]);
    }

    public function destroyInstitution($id) {
        $inst = Institution::findOrFail($id);
        
        // Optionally check for associated users before deleting
        if ($inst->users()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete institution with active users. Reassign users first.'
            ], 422);
        }

        $inst->delete();
        return response()->json(['message' => 'Institution deleted successfully.']);
    }

    // --- Subscriptions ---
    public function getSubscriptionPlans() {
        try {
            return response()->json(SubscriptionPlan::withCount('institutions')->get());
        } catch (\Exception $e) {
            \Log::error("Subscription Plan list error: " . $e->getMessage());
            return response()->json([
                'error' => $e->getMessage(),
                'trace' => 'Failed to load plans'
            ], 500); 
        }
    }

    public function storeSubscriptionPlan(Request $request) {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'max_students' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'features' => 'nullable|array'
        ]);
        $plan = SubscriptionPlan::create($data);
        return response()->json($plan, 201);
    }

    public function updateSubscriptionPlan(Request $request, $id) {
        $plan = SubscriptionPlan::findOrFail($id);
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'price' => 'sometimes|required|numeric|min:0',
            'max_students' => 'sometimes|required|integer|min:0',
            'description' => 'nullable|string',
            'features' => 'nullable|array'
        ]);
        $plan->update($data);
        return response()->json($plan);
    }

    public function destroySubscriptionPlan($id) {
        $plan = SubscriptionPlan::findOrFail($id);
        if ($plan->institutions()->count() > 0) {
            return response()->json(['message' => 'Cannot delete a plan with active subscribers.'], 422);
        }
        $plan->delete();
        return response()->json(['message' => 'Subscription plan deleted.']);
    }

    // --- Settings ---
    public function getSettings() {
        $settings = Setting::all()->groupBy('group');
        // Ensure even an empty collection is returned as a JSON object {} instead of []
        return response()->json($settings->isEmpty() ? new \stdClass() : $settings);
    }

    public function updateSettings(Request $request) {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'nullable|string',
            'settings.*.group' => 'nullable|string'
        ]);

        foreach ($request->settings as $s) {
            Setting::updateOrCreate(
                ['key' => $s['key']],
                ['value' => $s['value'], 'group' => $s['group'] ?? 'general']
            );
        }

        return response()->json(['message' => 'Settings updated successfully.']);
    }
}
