<?php
// TEMP diagnostic - delete after use.
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;

set_time_limit(60);

$request = Request::create('/admin/pos', 'POST');
$app->instance('request', $request);

$handler = $app->make(Illuminate\Contracts\Debug\ExceptionHandler::class);

foreach ([
    'runtime' => new RuntimeException('probe failure'),
    'query' => new Illuminate\Database\QueryException('pgsql', 'insert into "users" ("role") values (?)', ['user'], new PDOException('SQLSTATE[23514]: Check violation: 7 ERROR: new row for relation "users" violates check constraint "users_role_check"')),
] as $label => $e) {
    $t = microtime(true);
    try {
        $response = $handler->render($request, $e);
        printf("[%s] rendered in %.3fs, status=%d, bytes=%d\n", $label, microtime(true) - $t, $response->getStatusCode(), strlen($response->getContent()));
    } catch (Throwable $inner) {
        printf("[%s] THREW after %.3fs -> %s: %s\n", $label, microtime(true) - $t, get_class($inner), $inner->getMessage());
    }
}

echo "Compiled views now: ".count(glob(storage_path('framework/views/*.php')))."\n";
