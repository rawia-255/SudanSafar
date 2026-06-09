<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * POST /api/v1/payments
     * Process payment for a booking
     *
     * Supported methods: mobile_money | card | cash
     */
    public function pay(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:bookings,id',
            'method'     => 'required|in:mobile_money,card,cash',
            'phone'      => 'required_if:method,mobile_money|nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $booking = Booking::find($request->booking_id);

        // Ownership check
        if ($booking->user_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'غير مصرح.'], 403);
        }

        if ($booking->payment_status === 'paid') {
            return response()->json(['status' => false, 'message' => 'تم دفع هذا الحجز مسبقاً.'], 400);
        }

        if ($booking->status === 'cancelled') {
            return response()->json(['status' => false, 'message' => 'لا يمكن الدفع لحجز ملغي.'], 400);
        }

        DB::beginTransaction();
        try {
            // In production: integrate with payment gateway (e.g. Fawry, MTN Money)
            $payment = Payment::create([
                'booking_id'      => $booking->id,
                'amount'          => $booking->total_price,
                'method'          => $request->method,
                'phone'           => $request->phone,
                'status'          => 'success', // mock success
                'transaction_ref' => 'TXN-' . strtoupper(Str::random(10)),
            ]);

            $booking->update([
                'payment_status' => 'paid',
                'status'         => 'confirmed',
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء معالجة الدفع.'], 500);
        }

        return response()->json([
            'status'  => true,
            'message' => 'تم الدفع بنجاح. تذكرتك محجوزة!',
            'data'    => [
                'booking_ref'     => $booking->booking_ref,
                'payment_id'      => $payment->id,
                'transaction_ref' => $payment->transaction_ref,
                'amount'          => $payment->amount,
                'method'          => $payment->method,
                'status'          => $payment->status,
            ],
        ]);
    }

    /**
     * GET /api/v1/payments/{id}
     */
    public function show(Request $request, $id)
    {
        $payment = Payment::with('booking')->find($id);

        if (! $payment || $payment->booking->user_id !== $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'الدفعة غير موجودة.'], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $payment,
        ]);
    }
}
