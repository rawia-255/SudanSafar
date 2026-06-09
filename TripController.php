<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TripController extends Controller
{
    /**
     * GET /api/v1/trips/search
     * Search trips by from_state, to_state, date
     */
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from'  => 'required|string',
            'to'    => 'required|string',
            'date'  => 'required|date|after_or_equal:today',
            'sort'  => 'sometimes|in:price,time,duration',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $query = Trip::with('company:id,name,company_name')
            ->search($request->from, $request->to, $request->date);

        // Sorting
        switch ($request->sort) {
            case 'price':
                $query->orderBy('price');
                break;
            case 'duration':
                $query->orderBy('departure_time');
                break;
            default: // time
                $query->orderBy('departure_time');
        }

        $trips = $query->get()->map(fn ($t) => $this->tripResource($t));

        return response()->json([
            'status' => true,
            'data'   => $trips,
            'count'  => $trips->count(),
        ]);
    }

    /**
     * GET /api/v1/trips/{id}
     */
    public function show($id)
    {
        $trip = Trip::with('company:id,name,company_name')->find($id);

        if (! $trip) {
            return response()->json(['status' => false, 'message' => 'الرحلة غير موجودة.'], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $this->tripResource($trip),
        ]);
    }

    /**
     * GET /api/v1/trips/{id}/seats
     * Returns seat map for the trip
     */
    public function seats($id)
    {
        $trip = Trip::find($id);

        if (! $trip) {
            return response()->json(['status' => false, 'message' => 'الرحلة غير موجودة.'], 404);
        }

        // Get booked seat numbers for this trip
        $bookedSeats = $trip->bookings()
            ->whereIn('status', ['confirmed', 'pending'])
            ->pluck('seat_number')
            ->toArray();

        $seats = [];
        for ($i = 1; $i <= $trip->total_seats; $i++) {
            $seats[] = [
                'seat_number' => $i,
                'status'      => in_array($i, $bookedSeats) ? 'booked' : 'available',
            ];
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'trip_id'     => $trip->id,
                'total_seats' => $trip->total_seats,
                'seats'       => $seats,
            ],
        ]);
    }

    // -------------------------------------------------------
    // Helper
    // -------------------------------------------------------
    private function tripResource(Trip $trip): array
    {
        return [
            'id'               => $trip->id,
            'from_state'       => $trip->from_state,
            'to_state'         => $trip->to_state,
            'departure_date'   => $trip->departure_date->format('Y-m-d'),
            'departure_time'   => $trip->departure_time,
            'price'            => $trip->price,
            'total_seats'      => $trip->total_seats,
            'available_seats'  => $trip->available_seats,
            'status'           => $trip->status,
            'bus_type'         => $trip->bus_type,
            'notes'            => $trip->notes,
            'company'          => $trip->company ? [
                'id'   => $trip->company->id,
                'name' => $trip->company->company_name ?? $trip->company->name,
            ] : null,
        ];
    }
}
