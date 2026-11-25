<?php
// TEMP verification - delete after use.
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "--- users_role_check ---\n";
foreach (DB::select("SELECT pg_get_constraintdef(oid) AS def FROM pg_constraint WHERE conname = 'users_role_check'") as $r) {
    echo $r->def."\n";
}

echo "--- column default ---\n";
foreach (DB::select("SELECT column_default FROM information_schema.columns WHERE table_name='users' AND column_name='role'") as $r) {
    echo ($r->column_default ?? 'NULL')."\n";
}

echo "--- walk-in insert (role => 'user') ---\n";
try {
    $u = App\Models\User::firstOrCreate(
        ['email' => 'walkin@nemsu.edu.ph'],
        ['name' => 'Walk-in Customer', 'password' => bcrypt('x'), 'role' => 'user']
    );
    echo "OK id={$u->id} role={$u->role} wasRecentlyCreated=".($u->wasRecentlyCreated ? 'yes' : 'no')."\n";
} catch (Throwable $e) {
    echo 'FAILED -> '.get_class($e).': '.$e->getMessage()."\n";
}

echo "--- vendor_admin insert check ---\n";
try {
    DB::transaction(function () {
        App\Models\User::create(['email' => 'tmp_vendor@nemsu.edu.ph', 'name' => 'tmp', 'password' => bcrypt('x'), 'role' => 'vendor_admin']);
        throw new RuntimeException('rollback');
    });
} catch (RuntimeException $e) {
    echo "vendor_admin accepted, rolled back\n";
} catch (Throwable $e) {
    echo 'FAILED -> '.get_class($e).': '.$e->getMessage()."\n";
}

echo "--- distinct roles ---\n";
foreach (DB::select('SELECT role, count(*) c FROM users GROUP BY role ORDER BY role') as $r) {
    echo "{$r->role} = {$r->c}\n";
}
