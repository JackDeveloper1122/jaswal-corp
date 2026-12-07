<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

echo "Checking current schema...\n";

if (! Schema::hasColumn('users', 'invite_token')) {
    DB::statement("ALTER TABLE users ADD COLUMN invite_token VARCHAR(80) NULL, ADD COLUMN invite_token_expires_at TIMESTAMP NULL, ADD UNIQUE KEY users_invite_token_unique (invite_token)");
    echo "users.invite_token + invite_token_expires_at => CREATED\n";
} else {
    echo "users.invite_token => already exists\n";
}

if (! Schema::hasColumn('project_budgets', 'contract_date')) {
    DB::statement("ALTER TABLE project_budgets ADD COLUMN contract_date DATE NULL");
    echo "project_budgets.contract_date => CREATED\n";
} else {
    echo "project_budgets.contract_date => already exists\n";
}

if (! Schema::hasTable('site_settings')) {
    DB::statement("CREATE TABLE site_settings (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `key` VARCHAR(100) NOT NULL,
        `value` TEXT NULL,
        created_at TIMESTAMP NULL DEFAULT NULL,
        updated_at TIMESTAMP NULL DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY site_settings_key_unique (`key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "site_settings table => CREATED\n";
} else {
    echo "site_settings table => already exists\n";
}

echo "\nDone.\n";
