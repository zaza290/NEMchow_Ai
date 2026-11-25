<?php
// TEMP diagnostic - delete after use.
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_time_limit(60);

use Illuminate\Http\Request;

$item = App\Models\MenuItem::orderBy('id')->first();
if (! $item) { exit("no menu items to test with\n"); }
printf("menu item #%d %s stock=%s\n", $item->id, $item->name, $item->current_stock);

$ordersBefore = App\Models\Order::count();

$request = Request::create('/admin/pos', 'POST', [
    'customer_name' => 'E2E Probe',
    'payment_method' => 'cod',
    'items' => [['menu_item_id' => $item->id, 'quantity' => 999999]],
]);
$request->headers->set('referer', 'http://localhost/admin/pos');
$app->instance('request', $request);
Illuminate\Support\Facades\Redirect::setSession($app['session']->driver());
$app['session']->driver()->start();

$t = microtime(true);
try {
    $response = $app->make(App\Http\Controllers\Admin\PosController::class)->store($request);
    $errors = $app['session']->driver()->get('errors');
    printf("handled in %.3fs -> %s status=%d\n", microtime(true) - $t, get_class($response), $response->getStatusCode());
    printf("flash error: %s\n", var_export($app['session']->driver()->get('error'), true));
    printf("errors.pos : %s\n", var_export($errors ? $errors->first('pos') : null, true));
} catch (Throwable $e) {
    printf("THREW after %.3fs -> %s: %s\n", microtime(true) - $t, get_class($e), $e->getMessage());
}

printf("orders before=%d after=%d (no order should be created)\n", $ordersBefore, App\Models\Order::count());
printf("menu item stock now=%s (unchanged)\n", $item->fresh()->current_stock);
