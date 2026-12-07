<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;

echo 'users.invite_token: '.(Schema::hasColumn('users', 'invite_token') ? 'OK' : 'MISSING')."\n";
echo 'users.invite_token_expires_at: '.(Schema::hasColumn('users', 'invite_token_expires_at') ? 'OK' : 'MISSING')."\n";
echo 'project_budgets.contract_date: '.(Schema::hasColumn('project_budgets', 'contract_date') ? 'OK' : 'MISSING')."\n";
echo 'site_settings table: '.(Schema::hasTable('site_settings') ? 'OK' : 'MISSING')."\n";
