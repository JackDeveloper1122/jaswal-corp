<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

$keys = [
    'manage_aop',
    'change-order.manage',
    'change-order.approve',
    'change-order.reject',
    'rfis.manage-all',
    'submittals.manage-all',
];

echo "Existing permissions before restore:\n";
foreach (Permission::orderBy('name')->pluck('name') as $name) {
    echo "  - {$name}\n";
}

echo "\nRestoring staff permission keys:\n";
foreach ($keys as $key) {
    $perm = Permission::firstOrCreate(
        ['name' => $key, 'guard_name' => 'web']
    );
    echo "  - {$key} => ".($perm->wasRecentlyCreated ? 'CREATED' : 'already existed')."\n";
}

app()[PermissionRegistrar::class]->forgetCachedPermissions();

echo "\nDone.\n";
