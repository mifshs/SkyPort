<?php

namespace Database\Seeders;

use App\Models\Flight;
use Illuminate\Database\Seeder;

class FlightSeeder extends Seeder
{
    public function run(): void
    {
        $flights = [
            ['number' => 'SU 1234', 'destination' => 'Москва (SVO)', 'departure_at' => now()->addDays(2)->setTime(10, 30)],
            ['number' => 'S7 1045', 'destination' => 'Санкт-Петербург (LED)', 'departure_at' => now()->addDays(3)->setTime(14, 20)],
            ['number' => 'DP 407', 'destination' => 'Сочи (AER)', 'departure_at' => now()->addDays(4)->setTime(21, 5)],
            ['number' => 'UT 512', 'destination' => 'Казань (KZN)', 'departure_at' => now()->addDays(5)->setTime(8, 15)],
            ['number' => 'FV 6021', 'destination' => 'Екатеринбург (SVX)', 'departure_at' => now()->addDays(6)->setTime(16, 45)],
            ['number' => 'N4 318', 'destination' => 'Калининград (KGD)', 'departure_at' => now()->addDays(7)->setTime(12, 0)],
        ];

        foreach ($flights as $flight) {
            Flight::updateOrCreate(
                ['number' => $flight['number']],
                [
                    'destination' => $flight['destination'],
                    'departure_at' => $flight['departure_at'],
                ]
            );
        }
    }
}
