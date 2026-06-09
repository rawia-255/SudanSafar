<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CompanyController extends Controller
{
    /**
     * GET /api/v1/company/dashboard
     */
    public function dashboard(Request $request)
    {
        $company = $request->user();

        $totalTrips    = Trip::where('company_id', $company->id)->count();
        $activeTrips   = Trip::where('company_id', $company->id)->where('status', 'active')->count();
        $totalBookings = Booking::whereHas('trip', fn ($q) => $q->where('company_id', $company->id))->count();
        $totalRevenue  = Booking::whereHas('trip', fn ($q) => $q->where('company_id', $company->id))
            ->where('payment_status', 'paid')->sum('total_price');

        return response()->json([
            'status' => true,
            'data'   => [
                'company_name'  => $company->company_name,
                'total_trips'   => $totalTrips,
                'active_trips'  => $activeTrips,
                'total_bookings'=> $totalBookings,
                'total_revenue' => $totalRevenue,
            ],
        ]);
    }

    /**
     * GET /api/v1/company/trips
     */
    public function trips(Request $request)
    {
        $trips = Trip::where('company_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn ($t) => $this->tripResource($t));

        return response()->json([
            'status' => true,
            'data'   => $trips,
        ]);
    }

    /**
     * POST /api/v1/company/trips
     */
    public function createTrip(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from_state'      => 'required|string',
            'to_state'        => 'required|string',
            'departure_date'  => 'required|date|after_or_equal:today',
            'departure_time'  => 'required|date_format:H:i',
            'price'           => 'required|numeric|min:1',
            'total_seats'     => 'required|integer|min:1|max:100',
            'bus_type'        => 'sometimes|string|max:100',
            'notes'           => 'sometimes|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $trip = Trip::create([
            'company_id'      => $request->user()->id,
            'from_state'      => $request->from_state,
            'to_state'        => $request->to_state,
            'departure_date'  => $request->departure_date,
            'departure_time'  => $request->departure_time,
            'price'           => $request->price,
            'total_seats'     => $request->total_seats,
            'available_seats' => $request->total_seats,
            'bus_type'        => $request->bus_type,
            'notes'           => $request->notes,
            'status'          => 'active',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'تمت إضافة الرحلة بنجاح.',
            'data'    => $this->tripResource($trip),
        ], 201);
    }

    /**
     * PUT /api/v1/company/trips/{id}
     */
    public function updateTrip(Request $request, $id)
    {
        $trip = Trip::where('id', $id)->where('company_id', $request->user()->id)->first();

        if (! $trip) {
            return response()->json(['status' => false, 'message' => 'الرحلة غير موجودة.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'from_state'     => 'sometimes|string',
            'to_state'       => 'sometimes|string',
            'departure_date' => 'sometimes|date',
            'departure_time' => 'sometimes|date_format:H:i',
            'price'          => 'sometimes|numeric|min:1',
            'total_seats'    => 'sometimes|integer|min:1|max:100',
            'bus_type'       => 'sometimes|string|max:100',
            'notes'          => 'sometimes|string|max:500',
            'status'         => 'sometimes|in:active,cancelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $trip->update($request->only([
            'from_state', 'to_state', 'departure_date', 'departure_time',
            'price', 'total_seats', 'bus_type', 'notes', 'status',
        ]));

        return response()->json([
            'status'  => true,
            'message' => 'تم تحديث الرحلة بنجاح.',
            'data'    => $this->tripResource($trip),
        ]);
    }

    /**
     * DELETE /api/v1/company/trips/{id}
     */
    public function deleteTrip(Request $request, $id)
    {
        $trip = Trip::where('id', $id)->where('company_id', $request->user()->id)->first();

        if (! $trip) {
            return response()->json(['status' => false, 'message' => 'الرحلة غير موجودة.'], 404);
        }

        $trip->delete();

        return response()->json([
            'status'  => true,
            'message' => 'تم حذف الرحلة بنجاح.',
        ]);
    }

    /**
     * GET /api/v1/company/bookings
     */
    public function bookings(Request $request)
    {
        $bookings = Booking::with('trip', 'user:id,name,phone')
            ->whereHas('trip', fn ($q) => $q->where('company_id', $request->user()->id))
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $bookings,
        ]);
    }

    /**
     * GET /api/v1/company/reports
     */
    public function reports(Request $request)
    {
        $companyId = $request->user()->id;

        $byTrip = Trip::where('company_id', $companyId)
            ->withCount('bookings')
            ->withSum(['bookings as revenue' => fn ($q) => $q->where('payment_status', 'paid')], 'total_price')
            ->get()
            ->map(fn ($t) => [
                'trip_id'    => $t->id,
                'route'      => "{$t->from_state} → {$t->to_state}",
                'date'       => $t->departure_date->format('Y-m-d'),
                'bookings'   => $t->bookings_count,
                'revenue'    => $t->revenue ?? 0,
            ]);

        return response()->json([
            'status' => true,
            'data'   => $byTrip,
        ]);
    }

    // -------------------------------------------------------
    private function tripResource(Trip $t): array
    {
        return [
            'id'              => $t->id,
            'from_state'      => $t->from_state,
            'to_state'        => $t->to_state,
            'departure_date'  => $t->departure_date->format('Y-m-d'),
            'departure_time'  => $t->departure_time,
            'price'           => $t->price,
            'total_seats'     => $t->total_seats,
            'available_seats' => $t->available_seats,
            'status'          => $t->status,
            'bus_type'        => $t->bus_type,
            'notes'           => $t->notes,
        ];
    }
}
