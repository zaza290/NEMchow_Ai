<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== CHECK CONSTRAINTS ON users ===\n";
foreach (DB::select("SELECT conname, pg_get_constraintdef(oid) AS def
                     FROM pg_constraint
                     WHERE conrelid = 'users'::regclass AND contype = 'c'") as $r) {
    echo $r->conname . ' => ' . $r->def . PHP_EOL;
}

echo PHP_EOL . "=== users.role COLUMN TYPE ===\n";
foreach (DB::select("SELECT column_name, data_type, character_maximum_length, column_default
                     FROM information_schema.columns
                     WHERE table_name = 'users' AND column_name IN ('role','status','store_id')") as $r) {
    echo $r->column_name . ' | ' . $r->data_type . ' | len=' . $r->character_maximum_length . ' | default=' . $r->column_default . PHP_EOL;
}

echo PHP_EOL . "=== DISTINCT users.role VALUES ===\n";
foreach (DB::table('users')->select('role', DB::raw('count(*) as c'))->groupBy('role')->orderBy('role')->get() as $r) {
    echo 'role=' . $r->role . ' count=' . $r->c . PHP_EOL;
}

echo PHP_EOL . "=== users.role CHECK if any ===\n";
$all = DB::select("SELECT conname FROM pg_constraint WHERE conrelid = 'users'::regclass");
foreach ($all as $r) {
    echo $r->conname . PHP_EOL;
}
