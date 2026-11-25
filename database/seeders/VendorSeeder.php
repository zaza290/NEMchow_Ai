<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class VendorSeeder extends Seeder
{
    /**
     * Seed dedicated vendor accounts, one per store (stores 1-3 by default).
     *
     * Accounts:
     *   vendor1@nemsu.test / Vendor@12345  -> Store 1
     *   vendor2@nemsu.test / Vendor@12345  -> Store 2
     *   vendor3@nemsu.test / Vendor@12345  -> Store 3
     *
     * The password can be overridden via the VENDOR_SEED_PASSWORD env key.
     * CHANGE IT BEFORE DEPLOYING TO PRODUCTION.
     */
    public function run(): void
    {
        $password = env('VENDOR_SEED_PASSWORD', 'Vendor@12345');
        $total = (int) env('VENDOR_SEED_COUNT', 3);

        $stores = Store::orderBy('id')->take($total)->get();

        if ($stores->count() < $total) {
            $this->command?->warn(
                "VendorSeeder expected at least {$total} stores but found {$stores->count()}. Run StoreSeeder first."
            );
        }

        foreach ($stores as $index => $store) {
            $number = $index + 1;

            $vendor = User::updateOrCreate(
                ['email' => "vendor{$number}@nemsu.test"],
                [
                    'name' => $store->name . ' Vendor',
                    'password' => Hash::make($password),
                    'role' => 'vendor',
                    'store_id' => $store->id,
                    'status' => 'active',
                    'is_active' => true,
                    'face_verified' => false,
                    'email_verified_at' => now(),
                ]
            );

            // Ensure the store points back at its vendor account.
            $store->update(['vendor_id' => $vendor->id]);

            $this->command?->info("Vendor account ready: {$vendor->email} -> {$store->name}");
        }
    }
}
