<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        foreach (Status::TITLES as $title) {
            Status::firstOrCreate(['title' => $title]);
        }

        $admin = User::firstOrNew(['login' => 'administrator']);
        $admin->forceFill([
            'lastname' => 'Диспетчер',
            'firstname' => 'аэропорта',
            'middlename' => null,
            'tel' => '+7 900 000-00-00',
            'email' => 'admin@skyport.local',
            'email_verified_at' => now(),
            'password' => 'administrator',
            'role' => 'admin',
        ])->save();

        $this->call(FlightSeeder::class);
    }
}
