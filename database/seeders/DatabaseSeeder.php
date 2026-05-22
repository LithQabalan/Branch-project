<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
   public function run(): void
{
    // إنشاء مستخدم برصيد 5000 ليرة/دولار مثلاً
    \App\Models\User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => bcrypt('password123'),
        'balance' => 5000.00,
    ]);

    // إنشاء منتج بمخزون 10 قطع
    \App\Models\Product::create([
        'name' => 'Laptop',
        'price' => 1200.00,
        'stock' => 10,
        'version' => 0,
    ]);
}
}
