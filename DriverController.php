<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\Booking;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    public function currentTrip(Request $request)
    {
        $driver = $request->user();
        $trip = Trip::where('driver_id', $driver->id)
                    ->whereIn('status', ['active', 'completed'])
                    ->orderBy('departure_date', 'asc')
                    ->first();

        if (!$trip) {
            return response()->json(['status' => false, 'message' => 'لا توجد رحلات مجدولة باسمك حالياً.'], 404);
        }

        return response()->json([
            'status' => true,
            'data' => [
                'trip_id'         => $trip->id,
                'from_state'      => $trip->from_state,
                'to_state'        => $trip->to_state,
                'departure_date'  => $trip->departure_date->format('Y-m-d'),
                'departure_time'  => $trip->departure_time,
                'bus_type'        => $trip->bus_type ?? 'باص سياحي',
                'status'          => $trip->status,
                'total_seats'     => $trip->total_seats,
                'booked_seats'    => $trip->total_seats - $trip->available_seats,
            ]
        ]);
    }

    public function passengerManifest($id, Request $request)
    {
        $driver = $request->user();
        $trip = Trip::where('id', $id)->where('driver_id', $driver->id)->first();

        if (!$trip) {
            return response()->json(['status' => false, 'message' => 'غير مصرح لك بالوصول لكشف هذه الرحلة.'], 403);
        }

        $passengers = Booking::where('trip_id', $id)
            ->whereIn('status', ['confirmed', 'pending'])
            ->orderBy('seat_number', 'asc')
            ->get(['seat_number', 'passenger_name', 'passenger_phone', 'payment_status']);

        return response()->json([
            'status' => true,
            'trip_id' => $trip->id,
            'count' => $passengers->count(),
            'data' => $passengers
        ]);
    }
}