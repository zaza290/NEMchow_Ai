<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StoreAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stores = Store::all();

        foreach ($stores as $store) {
            $email = Str::slug($store->name) . '@chowzone.com';
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $store->name . ' Admin',
                    'password' => Hash::make('password'),
                    'role' => 'vendor_admin',
                    'store_id' => $store->id,
                    'status' => 'active',
                ]
            );

            // Also link the store to this user as vendor_id
            $store->update(['vendor_id' => $user->id]);
        }
    }
}
