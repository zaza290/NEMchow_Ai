<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_vendor_can_update_store_profile_with_photo(): void
    {
        Storage::fake('public');

        $store = Store::create([
            'name' => "Enjoy Kiddos' Hub",
            'slug' => 'enjoy-kiddos-hub',
            'is_open' => true,
        ]);
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($vendor)->post(route('vendor.settings.update'), [
            '_method' => 'patch',
            'name' => "Enjoy Kiddos' Hub",
            'description' => 'Fresh meals and snacks.',
            'opening_hours' => 'Mon–Sat, 7:00 AM – 6:00 PM',
            'is_open' => '1',
            'image' => UploadedFile::fake()->createWithContent(
                'store.png',
                base64_decode(self::PNG)
            ),
        ]);

        $response->assertRedirect();

        $store->refresh();
        $this->assertSame("Enjoy Kiddos' Hub", $store->name);
        $this->assertSame('Fresh meals and snacks.', $store->description);
        $this->assertSame('Mon–Sat, 7:00 AM – 6:00 PM', $store->opening_hours);
        $this->assertNotNull($store->image);
        Storage::disk('public')->assertExists($store->image);
    }
}
