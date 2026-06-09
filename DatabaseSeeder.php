<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin
        User::create([
            'name'     => 'Admin Sudan Safers',
            'email'    => 'admin@sudansafers.com',
            'phone'    => '0900000000',
            'password' => Hash::make('admin123'),
            'role'     => 'admin',
            'status'   => 'active',
        ]);

        // 2. Company
        $company = User::create([
            'name'             => 'شركة النيل للنقل',
            'email'            => 'nile@transport.sd',
            'phone'            => '0911111111',
            'password'         => Hash::make('company123'),
            'role'             => 'company',
            'status'           => 'active',
            'company_name'     => 'شركة النيل للنقل',
            'company_license'  => 'LIC-2024-001',
        ]);

        // 3. Driver
        $driverUser = User::create([
            'name'     => 'السائق عثمان صالح',
            'email'    => 'othman@driver.com',
            'phone'    => '0933333333',
            'password' => Hash::make('driver123'),
            'role'     => 'driver',
            'status'   => 'active',
        ]);

        // 4. Passenger User
        $user = User::create([
            'name'     => 'محمد أحمد',
            'email'    => 'user@test.com',
            'phone'    => '0999999999',
            'password' => Hash::make('user123'),
            'role'     => 'user',
            'status'   => 'active',
        ]);

        // 5. Create Dynamic Trip
        $trip1 = Trip::create([
            'company_id'      => $company->id,
            'driver_id'       => $driverUser->id, 
            'from_state'      => 'الخرطوم',
            'to_state'        => 'بورتسودان',
            'departure_date'  => now()->addDays(3)->format('Y-m-d'),
            'departure_time'  => '06:00',
            'price'           => 15000,
            'total_seats'     => 40,
            'available_seats' => 39,
            'status'          => 'active',
            'bus_type'        => 'رجال أعمال (VIP)',
        ]);

        // 6. حقن المحطات الوسيطة التجريبية للرحلة دي
        DB::table('trip_stops')->insert([
            ['trip_id' => $trip1->id, 'stop_state' => 'شندي', 'stop_order' => 1, 'price_from_start' => 5000],
            ['trip_id' => $trip1->id, 'stop_state' => 'عطبرة', 'stop_order' => 2, 'price_from_start' => 8000],
            ['trip_id' => $trip1->id, 'stop_state' => 'هيا', 'stop_order' => 3, 'price_from_start' => 12000],
        ]);

        // 7. Booking
        Booking::create([
            'booking_ref'     => 'BK-' . strtoupper(uniqid()),
            'user_id'         => $user->id,
            'trip_id'         => $trip1->id,
            'seat_number'     => 15,
            'passenger_name'  => 'محمد أحمد',
            'passenger_phone' => '0999999999',
            'status'          => 'confirmed',
            'payment_status'  => 'paid',
            'total_price'     => 15000,
        ]);
    }
}