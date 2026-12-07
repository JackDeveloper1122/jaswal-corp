<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SiteSetting;

SiteSetting::set('company_name', 'Jaswal Corp');
echo "company_name setting now: " . SiteSetting::get('company_name') . "\n";
