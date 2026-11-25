<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Menu-item creation through the vendor portal, with and without an uploaded
 * image. The "without" case deliberately submits an empty-string file field
 * (the value Inertia sends for an untouched <input type="file">) to prove it no
 * longer blows up inside Symfony's MIME guesser.
 */
class VendorMenuTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A single pixel PNG - enough for fileinfo to detect a real image without
     * needing the GD extension (which FakeImage::image() requires).
     */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /**
     * @return array{0: User, 1: Store}
     */
    private function vendorWithStore(): array
    {
        $store = Store::create([
            'name' => 'Chow Zone',
            'slug' => 'chow-zone',
            'is_open' => true,
        ]);

        $vendor = User::factory()->create([
            'role' => 'vendor',
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        return [$vendor, $store];
    }

    public function test_vendor_can_create_a_menu_item_without_an_image(): void
    {
        [$vendor, $store] = $this->vendorWithStore();

        $response = $this->actingAs($vendor)->post(route('vendor.menu.store'), [
            'name' => 'Pancit Canton',
            'price' => 45,
            // Inertia sends an empty string for a file input that was never touched.
            'image' => '',
            'current_stock' => 10,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('menu_items', [
            'store_id' => $store->id,
            'name' => 'Pancit Canton',
            'image' => null,
        ]);
    }

    public function test_vendor_can_create_a_menu_item_with_an_image(): void
    {
        [$vendor, $store] = $this->vendorWithStore();

        Storage::fake('public');

        $response = $this->actingAs($vendor)->post(route('vendor.menu.store'), [
            'name' => 'Siomai Rice',
            'price' => 50,
            'current_stock' => 5,
            'image' => UploadedFile::fake()->createWithContent('siomai.png', base64_decode(self::PNG)),
        ]);

        $response->assertRedirect();

        $item = MenuItem::where('store_id', $store->id)->where('name', 'Siomai Rice')->firstOrFail();

        $this->assertNotNull($item->image);
        Storage::disk('public')->assertExists($item->image);
    }

    public function test_vendor_can_update_a_menu_item_with_multipart_form_data(): void
    {
        [$vendor, $store] = $this->vendorWithStore();
        Storage::fake('public');

        $item = MenuItem::create([
            'store_id' => $store->id,
            'name' => 'Old name',
            'description' => 'Old description',
            'price' => 25,
            'current_stock' => 5,
            'low_stock_threshold' => 2,
            'is_available' => true,
        ]);

        $this->actingAs($vendor)->post(route('vendor.menu.update', $item), [
            '_method' => 'patch',
            'name' => 'Updated name',
            'description' => 'Updated description',
            'price' => 35,
            'current_stock' => 12,
            'low_stock_threshold' => 4,
            'is_available' => false,
            'image' => UploadedFile::fake()->createWithContent('updated.png', base64_decode(self::PNG)),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('Updated name', $item->name);
        $this->assertSame('Updated description', $item->description);
        $this->assertSame('35.00', $item->price);
        $this->assertSame(12, $item->current_stock);
        $this->assertSame(4, $item->low_stock_threshold);
        $this->assertFalse($item->is_available);
        $this->assertNotNull($item->image);
        Storage::disk('public')->assertExists($item->image);

        $this->assertDatabaseHas('menu_items', [
            'id' => $item->id,
            'name' => 'Updated name',
        ]);
    }
}
