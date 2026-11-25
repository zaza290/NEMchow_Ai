<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('orders.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('admin.orders', function ($user) {
    return $user->role === 'admin';
});

// Per-store channel used by the Vendor dashboard for realtime order updates.
Broadcast::channel('store.{storeId}', function ($user, $storeId) {
    return $user->isVendorAccount()
        && (int) optional($user->vendorStore())->id === (int) $storeId;
});
