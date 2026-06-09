<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('trip_id')->constrained()->onDelete('cascade');
            $table->unsignedInteger('seat_number');
            $table->string('passenger_name');
            $table->string('passenger_phone');
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending');
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded'])->default('unpaid');
            $table->decimal('total_price', 10, 2);
            $table->timestamps();

            $table->unique(['trip_id', 'seat_number']); // prevent double booking
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
