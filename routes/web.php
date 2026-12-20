<?php
use App\Http\Controllers\Auth\FaceEnrollmentController;
use App\Http\Controllers\Auth\FaceLoginController;
use App\Http\Controllers\Auth\VendorAuthenticatedSessionController;
use App\Http\Controllers\Vendor as Vendor;
use App\Http\Controllers\AiChatController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\Admin;
use App\Models\Order;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public
Route::get('/', fn() => Inertia::render('Welcome'))->name('home');

// Auth routes (from Breeze)
require __DIR__.'/auth.php';

// Unified Dashboard route: sends each role to its own home.
Route::middleware('auth')->get('/dashboard', function () {
    $user = auth()->user();

    if ($user->isVendorAccount()) {
        return redirect()->route('vendor.dashboard');
    }

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return app(\App\Http\Controllers\CustomerDashboardController::class)
        ->index(request());
})->name('dashboard');

// ---------------------------------------------------------------------------
// Vendor portal
// ---------------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/vendor/login', [VendorAuthenticatedSessionController::class, 'create'])->name('vendor.login');
    Route::post('/vendor/login', [VendorAuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/dashboard', [Vendor\DashboardController::class, 'index'])->name('dashboard');

    // POS - the vendor's own store only.
    Route::get('/pos', [Vendor\PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [Vendor\PosController::class, 'store'])->name('pos.store');
    Route::get('/pos/{order}/payment-success', [Vendor\PosController::class, 'paymentSuccess'])->name('pos.payment-success');
    Route::get('/pos/{order}/payment-cancel', [Vendor\PosController::class, 'paymentCancel'])->name('pos.payment-cancel');
    // Printable receipt for a walk-in sale (auto-shown after payment, and used
    // as the "reprint" target from orders / recent sales).
    Route::get('/pos/{order}/receipt', [Vendor\PosController::class, 'receipt'])->name('pos.receipt');

    // Inventory - stock levels, stock in/out, low-stock warnings.
    Route::get('/inventory', [Vendor\InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [Vendor\InventoryController::class, 'store'])->name('inventory.store');
    Route::patch('/inventory/{menuItem}', [Vendor\InventoryController::class, 'update'])->name('inventory.update');
    Route::post('/inventory/{menuItem}/adjust', [Vendor\InventoryController::class, 'adjust'])->name('inventory.adjust');
    Route::delete('/inventory/{menuItem}', [Vendor\InventoryController::class, 'destroy'])->name('inventory.destroy');

    // Menu management - items, prices, availability, images.
    Route::get('/menu', [Vendor\MenuController::class, 'index'])->name('menu.index');
    Route::post('/menu', [Vendor\MenuController::class, 'store'])->name('menu.store');
    Route::patch('/menu/{menuItem}', [Vendor\MenuController::class, 'update'])->name('menu.update');
    Route::patch('/menu/{menuItem}/availability', [Vendor\MenuController::class, 'toggleAvailability'])->name('menu.availability');
    Route::delete('/menu/{menuItem}', [Vendor\MenuController::class, 'destroy'])->name('menu.destroy');

    // Incoming orders + status updates.
    Route::get('/orders', [Vendor\OrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [Vendor\OrderController::class, 'updateStatus'])->name('orders.status');

    // Sales reports + CSV export.
    Route::get('/reports', [Vendor\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [Vendor\ReportController::class, 'export'])->name('reports.export');

    // Store profile / settings.
    Route::get('/settings', [Vendor\SettingController::class, 'index'])->name('settings.index');
    Route::patch('/settings', [Vendor\SettingController::class, 'update'])->name('settings.update');

    // Own profile.
    Route::get('/profile', [Vendor\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [Vendor\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [Vendor\ProfileController::class, 'updatePassword'])->name('profile.password');
});

// ---------------------------------------------------------------------------
// Face verification ("sign in with face" + enrollment)
// ---------------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/face-login', [FaceLoginController::class, 'create'])->name('face.login');

    Route::post('/face-login/identify', [FaceLoginController::class, 'identify'])
        ->middleware('throttle:face-login')
        ->name('face.login.identify');

    Route::get('/face-login/confirm', [FaceLoginController::class, 'confirmPage'])
        ->name('face.login.confirm');

    Route::post('/face-login/confirm', [FaceLoginController::class, 'confirm'])
        ->name('face.login.confirm.submit');

    Route::post('/face-login/cancel', [FaceLoginController::class, 'cancel'])
        ->name('face.login.cancel');
});

Route::middleware('auth')->group(function () {
    Route::get('/face/enroll', [FaceEnrollmentController::class, 'edit'])->name('face.enroll');
    Route::post('/face/enroll', [FaceEnrollmentController::class, 'store']);
    Route::delete('/face/enroll', [FaceEnrollmentController::class, 'destroy'])->name('face.remove');
});

// ---------------------------------------------------------------------------
// Customer Routes
// ---------------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/customer/notifications', [CustomerNotificationController::class, 'index'])->name('customer.notifications.index');
    Route::patch('/customer/notifications/{notification}/read', [CustomerNotificationController::class, 'markAsRead'])->name('customer.notifications.read');
    Route::patch('/customer/notifications/read-all', [CustomerNotificationController::class, 'markAllAsRead'])->name('customer.notifications.read-all');

    Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
    Route::get('/stores/{store}', [StoreController::class, 'show'])->name('stores.show');

    // Customer-facing cart page (separate from the JSON cart API)
    Route::get('/my-cart', function () {
        return Inertia::render('Cart/Index');
    })->name('cart.page');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/{order}/hide', [OrderController::class, 'hideFromHistory'])->name('orders.hide');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/orders/{order}/receipt', function (Order $order) {
        $user = auth()->user();

        $ownsOrder = $order->user_id === $user->id;
        $isAdmin = $user->isAdmin();
        $isStoreVendor = $user->store_id && (int) $user->store_id === (int) $order->store_id;

        abort_unless($ownsOrder || $isAdmin || $isStoreVendor, 403);

        $order->load(['user', 'store', 'orderItems.menuItem', 'payment']);
        return Inertia::render('Orders/Receipt', ['order' => $order]);
    })->name('orders.receipt');
    Route::patch('/orders/{order}/confirm-delivery', [OrderController::class, 'confirmDelivery'])->name('orders.confirm-delivery');

    // PayMongo Payment Routes (Multi-Vendor Transaction)
    Route::get('/transactions/{transaction}/success', [PaymentController::class, 'transactionSuccess'])->name('transaction.success');
    Route::get('/transactions/{transaction}/cancel', [PaymentController::class, 'transactionCancel'])->name('transaction.cancel');

    Route::post('/orders/{order}/ratings', [RatingController::class, 'store'])->name('ratings.store');

    // NEMChow AI assistant
    Route::post('/ai/chat', [AiChatController::class, 'chat'])
        ->middleware('throttle:30,1')
        ->name('ai.chat');

    // Cart Routes (Database Backed)
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{id}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
});

// ---------------------------------------------------------------------------
// Admin Routes - system administration only.
// POS / Inventory / per-store menu editing now live in the vendor portal.
// ---------------------------------------------------------------------------
Route::get('/admin/login', function () {
    return Inertia::render('Admin/Login');
})->name('admin.login');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/feedback', [Admin\FeedbackController::class, 'index'])->name('feedback.index');
    // TEMPORARY: Admin-only face profile diagnostic. Remove after Render check.
    Route::get('/face-diagnostic', function () {
        $profiles = \App\Models\FaceProfile::with('user')->get();
        $length = (int) config('face.descriptor_length', 128);

        $active = 0;
        $eligible = 0;
        $decrypted = 0;
        $invalid = 0;
        $decryptFailures = 0;

        foreach ($profiles as $profile) {
            if ($profile->is_active) {
                $active++;
            }

            if (
                $profile->is_active
                && $profile->user
                && $profile->user->is_active
                && $profile->user->face_verified
            ) {
                $eligible++;
            }

            try {
                $descriptor = $profile->encrypted_descriptor;

                if (
                    is_array($descriptor)
                    && \App\Services\FaceMatcher::isValidDescriptor($descriptor, $length)
                ) {
                    $decrypted++;
                } else {
                    $invalid++;
                }
            } catch (\Illuminate\Contracts\Encryption\DecryptException $exception) {
                $decryptFailures++;
            }
        }

        return response()->json([
            'diagnostic' => 'Face profile diagnostic (read-only)',
            'descriptor_length' => $length,
            'threshold' => config('face.match_threshold'),
            'face_enabled' => (bool) config('face.enabled'),
            'total_profiles' => $profiles->count(),
            'active_profiles' => $active,
            'eligible_profiles' => $eligible,
            'successfully_decrypted' => $decrypted,
            'invalid_descriptors' => $invalid,
            'decryption_failures' => $decryptFailures,
        ]);
    })->name('face.diagnostic');


    // TEMPORARY: Admin-only, read-only per-profile decryption status.
    Route::get('/face-profile-status', function () {
        $profiles = \App\Models\FaceProfile::with('user:id,is_active,face_verified,role')
            ->orderBy('id')
            ->get();

        $results = [];

        foreach ($profiles as $profile) {
            $eligible = $profile->is_active
                && $profile->user
                && $profile->user->is_active
                && $profile->user->face_verified;

            try {
                $descriptor = $profile->encrypted_descriptor;

                $valid = is_array($descriptor)
                    && \App\Services\FaceMatcher::isValidDescriptor(
                        $descriptor,
                        (int) config('face.descriptor_length', 128)
                    );

                $status = $valid ? 'decrypted_valid' : 'decrypted_invalid';
            } catch (\Illuminate\Contracts\Encryption\DecryptException $exception) {
                $status = 'decrypt_failed';
            }

            $results[] = [
                'profile_id' => $profile->id,
                'user_id' => $profile->user_id,
                'role' => $profile->user?->role,
                'active' => (bool) $profile->is_active,
                'eligible' => (bool) $eligible,
                'decryption_status' => $status,
            ];
        }

        return response()->json([
            'diagnostic' => 'Per-profile face decryption status (read-only)',
            'profiles' => $results,
            'database_modified' => false,
        ]);
    })->name('face.profile-status');
    // TEMPORARY: Read-only preview of non-vendor face reset.

    // TEMPORARY: Read-only face encryption diagnostic grouped by enrollment date.
    Route::get('/face-reset-preview', function () {
        $profiles = \App\Models\FaceProfile::with('user')->get();

        $dateGroups = [];
        $orphanProfiles = 0;

        foreach ($profiles as $profile) {
            $date = $profile->created_at
                ? $profile->created_at->format('Y-m-d')
                : 'unknown';

            if (! isset($dateGroups[$date])) {
                $dateGroups[$date] = [
                    'profiles' => 0,
                    'decrypted' => 0,
                    'failed' => 0,
                    'by_role' => [],
                ];
            }

            $role = $profile->user?->role ?: 'orphan';

            if (! $profile->user) {
                $orphanProfiles++;
            }

            if (! isset($dateGroups[$date]['by_role'][$role])) {
                $dateGroups[$date]['by_role'][$role] = [
                    'profiles' => 0,
                    'decrypted' => 0,
                    'failed' => 0,
                ];
            }

            $dateGroups[$date]['profiles']++;
            $dateGroups[$date]['by_role'][$role]['profiles']++;

            try {
                $descriptor = $profile->encrypted_descriptor;

                $valid = is_array($descriptor)
                    && \App\Services\FaceMatcher::isValidDescriptor(
                        $descriptor,
                        (int) config('face.descriptor_length', 128)
                    );

                if ($valid) {
                    $dateGroups[$date]['decrypted']++;
                    $dateGroups[$date]['by_role'][$role]['decrypted']++;
                } else {
                    $dateGroups[$date]['failed']++;
                    $dateGroups[$date]['by_role'][$role]['failed']++;
                }
            } catch (\Illuminate\Contracts\Encryption\DecryptException $exception) {
                $dateGroups[$date]['failed']++;
                $dateGroups[$date]['by_role'][$role]['failed']++;
            }
        }

        ksort($dateGroups);

        return response()->json([
            'current_app_key_fingerprint' => substr(hash('sha256', (string) config('app.key')), 0, 16),
            'diagnostic' => 'Face encryption by enrollment date - READ ONLY',
            'total_profiles' => $profiles->count(),
            'profiles_by_enrollment_date' => $dateGroups,
            'orphan_profiles' => $orphanProfiles,
            'database_modified' => false,
        ]);
    })->name('face.reset-preview');



    // TEMPORARY: Protected full face-authentication reset. Preserves all profile rows and ciphertext.
    Route::post('/face-reset', function (\Illuminate\Http\Request $request) {
        if ($request->input('confirmation') !== 'RESET_ALL_FACE_PROFILES') {
            return response()->json([
                'success' => false,
                'message' => 'Exact confirmation phrase required.',
                'database_modified' => false,
            ], 422);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () {
            $activeProfiles = \Illuminate\Support\Facades\DB::table('face_profiles')
                ->where('is_active', true)
                ->count();

            $verifiedUsers = \Illuminate\Support\Facades\DB::table('users')
                ->where('face_verified', true)
                ->count();

            $deactivatedProfiles = \Illuminate\Support\Facades\DB::table('face_profiles')
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            $unverifiedUsers = \Illuminate\Support\Facades\DB::table('users')
                ->where('face_verified', true)
                ->update([
                    'face_verified' => false,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Face authentication reset completed.',
                'profiles_deactivated' => $deactivatedProfiles,
                'users_unverified' => $unverifiedUsers,
                'previously_active_profiles' => $activeProfiles,
                'previously_face_verified_users' => $verifiedUsers,
                'encrypted_descriptors_preserved' => true,
                'database_transaction' => true,
            ]);
        });
    })->middleware('throttle:2,1')->name('face.reset');
    // Read-only overview of accounts enrolled in face sign-in.
    Route::get('/face-sign-in', [Admin\FaceSignInController::class, 'index'])
        ->name('face-sign-in.index');
    // Store Management (approve / suspend / create stores).
    Route::resource('stores', Admin\StoreController::class);

    // Order oversight (read-only monitoring of every store's orders).
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::patch('/orders/{order}/verify-payment', [Admin\OrderController::class, 'verifyPayment'])->name('orders.verify-payment');

    // System-wide payments.
    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');

    // System-wide income per store.
    Route::get('/income-per-store', [Admin\IncomePerStoreController::class, 'index'])->name('income-per-store.index');

    // User + vendor account management.
    Route::resource('users', Admin\UserController::class)->except(['create', 'store']);
    Route::patch('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
});

// Admin Forbidden (friendly page)
Route::get('/admin/forbidden', function () {
    return Inertia::render('Admin/Forbidden');
})->name('admin.forbidden');
