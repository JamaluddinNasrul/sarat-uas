<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;
use App\Models\Shift;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@kasircerdas.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Create cashier user
        User::create([
            'name' => 'Kasir 1',
            'email' => 'kasir1@kasircerdas.com',
            'password' => Hash::make('password'),
            'role' => 'cashier',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Kasir 2',
            'email' => 'kasir2@kasircerdas.com',
            'password' => Hash::make('password'),
            'role' => 'cashier',
            'is_active' => true,
        ]);

        // Create categories
        $categories = [
            ['name' => 'Makanan', 'description' => 'Produk makanan', 'icon' => '🍔', 'is_active' => true],
            ['name' => 'Minuman', 'description' => 'Produk minuman', 'icon' => '🥤', 'is_active' => true],
            ['name' => 'Snack', 'description' => 'Produk snack', 'icon' => '🍿', 'is_active' => true],
            ['name' => 'Lainnya', 'description' => 'Produk lainnya', 'icon' => '📦', 'is_active' => true],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }

        // Create shifts
        $shifts = [
            [
                'name' => 'Shift Pagi',
                'start_time' => '08:00',
                'end_time' => '16:00',
                'tolerance_late' => 15,
                'tolerance_early' => 15,
                'is_active' => true,
            ],
            [
                'name' => 'Shift Siang',
                'start_time' => '14:00',
                'end_time' => '22:00',
                'tolerance_late' => 15,
                'tolerance_early' => 15,
                'is_active' => true,
            ],
            [
                'name' => 'Shift Malam',
                'start_time' => '22:00',
                'end_time' => '06:00',
                'tolerance_late' => 15,
                'tolerance_early' => 15,
                'is_active' => true,
            ],
        ];

        foreach ($shifts as $shift) {
            Shift::create($shift);
        }
    }
}
