<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained('users')->onDelete('set null'); // خانة السائق
            $table->string('from_state');
            $table->string('to_state');
            $table->date('departure_date');
            $table->time('departure_time');
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('total_seats')->default(40);
            $table->unsignedInteger('available_seats')->default(40);
            $table->enum('status', ['active', 'cancelled', 'completed'])->default('active');
            $table->string('bus_type')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['from_state', 'to_state', 'departure_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
