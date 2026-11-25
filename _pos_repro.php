<?php

set_time_limit(12);

$type = $argv[1] ?? 'runtime';

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;

$request = Request::create('/admin/pos', 'POST', ['payment_method' => 'cod', 'items' => []]);
$request->headers->set('Accept', 'text/html');
app()->instance('request', $request);

$handler = app(Illuminate\Contracts\Debug\ExceptionHandler::class);

$exception = match ($type) {
    'query' => new \Illuminate\Database\QueryException(
        'pgsql',
        'insert into "users" ("email", "name", "password", "role") values (?, ?, ?, ?)',
        ['walkin@nemsu.edu.ph', 'Walk-in Customer', 'x', 'user'],
        new \PDOException('SQLSTATE[23514]: Check violation: 7 ERROR: new row for relation "users" violates check constraint "users_role_check"')
    ),
    'validate' => new \Illuminate\Validation\ValidationException(
        validator([], [])
    ),
    default => new \RuntimeException('Simple probe exception'),
};

$start = microtime(true);
try {
    $response = $handler->render($request, $exception);
    echo "[{$type}] RENDERED in " . round(microtime(true) - $start, 2) . "s, " . strlen($response->getContent()) . " bytes\n";
} catch (\Throwable $t) {
    echo "[{$type}] THREW after " . round(microtime(true) - $start, 2) . "s -> " . get_class($t) . ': ' . substr($t->getMessage(), 0, 160) . PHP_EOL;
}
