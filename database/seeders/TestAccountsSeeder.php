<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TestAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Create/Update Admin
        User::updateOrCreate(
            ['email' => 'admin@nemsu.edu.ph'],
            [
                'name' => 'System Administrator',
                'password' => $password,
                'role' => 'admin',
                'status' => 'active',
                'department' => 'Administration',
                'phone' => '09123456789',
            ]
        );

        // 2. Create/Update 12 Store Vendors
        $stores = Store::all();
        foreach ($stores as $index => $store) {
            $email = 'store' . ($index + 1) . '@chowzone.com';
            $vendor = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $store->name . ' Manager',
                    'password' => $password,
                    'role' => 'vendor_admin',
                    'store_id' => $store->id,
                    'status' => 'active',
                    'phone' => '09' . str_pad($index + 1, 9, '0', STR_PAD_LEFT),
                ]
            );

            // Ensure store is linked to this vendor
            $store->update(['vendor_id' => $vendor->id]);
        }

        // 3. Create/Update Test Customer
        User::updateOrCreate(
            ['email' => 'customer@nemsu.edu.ph'],
            [
                'name' => 'Test Customer',
                'password' => $password,
                'role' => 'user',
                'status' => 'active',
                'student_id' => '2023-0001',
                'department' => 'CSIT',
                'phone' => '09876543210',
            ]
        );
    }
}
