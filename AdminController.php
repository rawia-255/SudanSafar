<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * GET /api/v1/admin/dashboard
     */
    public function dashboard()
    {
        return response()->json([
            'status' => true,
            'data'   => [
                'total_users'     => User::where('role', 'user')->count(),
                'total_companies' => User::where('role', 'company')->count(),
                'active_trips'    => Trip::where('status', 'active')->count(),
                'total_bookings'  => Booking::count(),
                'total_revenue'   => Booking::where('payment_status', 'paid')->sum('total_price'),
                'pending_companies' => User::where('role', 'company')->where('status', 'inactive')->count(),
            ],
        ]);
    }

    // ============================================================
    // Users
    // ============================================================

    public function users(Request $request)
    {
        $users = User::where('role', 'user')
            ->select('id', 'name', 'email', 'phone', 'status', 'created_at')
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $users]);
    }

    public function toggleUser($id)
    {
        $user = User::where('id', $id)->where('role', 'user')->first();

        if (! $user) {
            return response()->json(['status' => false, 'message' => 'المستخدم غير موجود.'], 404);
        }

        $user->update([
            'status' => $user->status === 'active' ? 'blocked' : 'active',
        ]);

        return response()->json([
            'status'  => true,
            'message' => $user->status === 'active' ? 'تم تفعيل المستخدم.' : 'تم تعطيل المستخدم.',
            'data'    => ['id' => $user->id, 'status' => $user->status],
        ]);
    }

    public function deleteUser($id)
    {
        $user = User::where('id', $id)->where('role', 'user')->first();

        if (! $user) {
            return response()->json(['status' => false, 'message' => 'المستخدم غير موجود.'], 404);
        }

        $user->delete();

        return response()->json(['status' => true, 'message' => 'تم حذف المستخدم.']);
    }

    // ============================================================
    // Companies
    // ============================================================

    public function companies()
    {
        $companies = User::where('role', 'company')
            ->select('id', 'name', 'company_name', 'email', 'phone', 'status', 'company_license', 'created_at')
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $companies]);
    }

    public function approveCompany($id)
    {
        return $this->updateCompanyStatus($id, 'active', 'تم اعتماد الشركة بنجاح.');
    }

    public function blockCompany($id)
    {
        return $this->updateCompanyStatus($id, 'blocked', 'تم حظر الشركة.');
    }

    public function activateCompany($id)
    {
        return $this->updateCompanyStatus($id, 'active', 'تم تفعيل الشركة.');
    }

    public function deleteCompany($id)
    {
        $company = User::where('id', $id)->where('role', 'company')->first();

        if (! $company) {
            return response()->json(['status' => false, 'message' => 'الشركة غير موجودة.'], 404);
        }

        $company->delete();

        return response()->json(['status' => true, 'message' => 'تم حذف الشركة.']);
    }

    // ============================================================
    // Trips
    // ============================================================

    public function trips()
    {
        $trips = Trip::with('company:id,company_name')
            ->latest()
            ->paginate(20);

        return response()->json(['status' => true, 'data' => $trips]);
    }

    public function deleteTrip($id)
    {
        $trip = Trip::find($id);

        if (! $trip) {
            return response()->json(['status' => false, 'message' => 'الرحلة غير موجودة.'], 404);
        }

        $trip->delete();

        return response()->json(['status' => true, 'message' => 'تم حذف الرحلة.']);
    }

    // ============================================================
    // Reports
    // ============================================================

    public function reports()
    {
        $topRoutes = Trip::selectRaw('from_state, to_state, COUNT(*) as trip_count, SUM(total_seats - available_seats) as booked_seats')
            ->groupBy('from_state', 'to_state')
            ->orderByDesc('booked_seats')
            ->limit(10)
            ->get();

        $topCompanies = User::where('role', 'company')
            ->withCount('trips')
            ->orderByDesc('trips_count')
            ->limit(10)
            ->get(['id', 'company_name', 'trips_count']);

        $revenueByMonth = Booking::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_price) as revenue")
            ->where('payment_status', 'paid')
            ->groupBy('month')
            ->orderBy('month')
            ->limit(12)
            ->get();

        return response()->json([
            'status' => true,
            'data'   => [
                'top_routes'       => $topRoutes,
                'top_companies'    => $topCompanies,
                'revenue_by_month' => $revenueByMonth,
            ],
        ]);
    }

    // -------------------------------------------------------
    private function updateCompanyStatus($id, $status, $message): \Illuminate\Http\JsonResponse
    {
        $company = User::where('id', $id)->where('role', 'company')->first();

        if (! $company) {
            return response()->json(['status' => false, 'message' => 'الشركة غير موجودة.'], 404);
        }

        $company->update(['status' => $status]);

        return response()->json([
            'status'  => true,
            'message' => $message,
            'data'    => ['id' => $company->id, 'status' => $company->status],
        ]);
    }
}
