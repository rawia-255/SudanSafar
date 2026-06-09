<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    /**
     * GET /api/v1/bookings
     * List all bookings for the authenticated user
     */
    public function index(Request $request)
    {
        $bookings = Booking::with('trip.company:id,company_name,name')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn ($b) => $this->bookingResource($b));

        return response()->json([
            'status' => true,
            'data'   => $bookings,
        ]);
    }

    /**
     * POST /api/v1/bookings
     * Create a new booking (reserve a seat)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'trip_id'          => 'required|exists:trips,id',
            'seat_number'      => 'required|integer|min:1',
            'passenger_name'   => 'required|string|max:255',
            'passenger_phone'  => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $trip = Trip::find($request->trip_id);

        if ($trip->status !== 'active') {
            return response()->json(['status' => false, 'message' => 'هذه الرحلة غير متاحة.'], 400);
        }

        if ($trip->available_seats <= 0) {
            return response()->json(['status' => false, 'message' => 'لا توجد مقاعد متاحة في هذه الرحلة.'], 400);
        }

        // Check seat not already booked
        $seatTaken = Booking::where('trip_id', $request->trip_id)
            ->where('seat_number', $request->seat_number)
            ->whereIn('status', ['confirmed', 'pending'])
            ->exists();

        if ($seatTaken) {
            return response()->json(['status' => false, 'message' => 'هذا المقعد محجوز بالفعل.'], 409);
        }

        DB::beginTransaction();
        try {
            $booking = Booking::create([
                'user_id'          => $request->user()->id,
                'trip_id'          => $trip->id,
                'seat_number'      => $request->seat_number,
                'passenger_name'   => $request->passenger_name,
                'passenger_phone'  => $request->passenger_phone,
                'status'           => 'pending',
                'payment_status'   => 'unpaid',
                'total_price'      => $trip->price,
            ]);

            // Decrement available seats
            $trip->decrement('available_seats');

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء الحجز.'], 500);
        }

        return response()->json([
            'status'  => true,
            'message' => 'تم الحجز بنجاح. يرجى إتمام الدفع.',
            'data'    => $this->bookingResource($booking->load('trip.company')),
        ], 201);
    }

    /**
     * GET /api/v1/bookings/{id}
     */
    public function show(Request $request, $id)
    {
        $booking = Booking::with('trip.company')->find($id);

        if (! $booking || $booking->user_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'الحجز غير موجود.'], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $this->bookingResource($booking),
        ]);
    }

    /**
     * POST /api/v1/bookings/{id}/cancel
     */
    public function cancel(Request $request, $id)
    {
        $booking = Booking::find($id);

        if (! $booking || $booking->user_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'الحجز غير موجود.'], 404);
        }

        if ($booking->status === 'cancelled') {
            return response()->json(['status' => false, 'message' => 'الحجز ملغي بالفعل.'], 400);
        }

        DB::beginTransaction();
        try {
            $booking->update(['status' => 'cancelled', 'payment_status' => 'refunded']);
            $booking->trip->increment('available_seats');
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء الإلغاء.'], 500);
        }

        return response()->json([
            'status'  => true,
            'message' => 'تم إلغاء الحجز بنجاح.',
            'data'    => $this->bookingResource($booking),
        ]);
    }

    // -------------------------------------------------------
    // Helper
    // -------------------------------------------------------
    private function bookingResource(Booking $b): array
    {
        return [
            'id'               => $b->id,
            'booking_ref'      => $b->booking_ref,
            'seat_number'      => $b->seat_number,
            'passenger_name'   => $b->passenger_name,
            'passenger_phone'  => $b->passenger_phone,
            'status'           => $b->status,
            'payment_status'   => $b->payment_status,
            'total_price'      => $b->total_price,
            'created_at'       => $b->created_at->toDateTimeString(),
            'trip'             => $b->trip ? [
                'id'             => $b->trip->id,
                'from_state'     => $b->trip->from_state,
                'to_state'       => $b->trip->to_state,
                'departure_date' => $b->trip->departure_date->format('Y-m-d'),
                'departure_time' => $b->trip->departure_time,
                'price'          => $b->trip->price,
                'company_name'   => $b->trip->company->company_name ?? ($b->trip->company->name ?? null),
            ] : null,
        ];
    }
}
