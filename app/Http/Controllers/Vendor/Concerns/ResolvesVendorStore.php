<?php

namespace App\Http\Controllers\Vendor\Concerns;

use App\Models\Store;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Shared helper for every Vendor controller: resolves the store owned by the
 * signed-in vendor. All vendor queries MUST be scoped through this so a vendor
 * can never read or write another store's data.
 */
trait ResolvesVendorStore
{
    protected function vendorStore(Request $request): Store
    {
        $store = $request->user()->vendorStore();

        if (! $store) {
            throw new NotFoundHttpException(
                'No store is linked to this vendor account. Please contact an administrator.'
            );
        }

        return $store;
    }
}
