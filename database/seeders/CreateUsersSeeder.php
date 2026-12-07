<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CreateUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $users = [
            [
                'name' => 'Subcontractor1',
                'email' => 'subcontractor1@jaswalcrops.com',
                'type' => 2,
                'password' => Hash::make('123456789'),
            ],
            [
                'name' => 'Subcontractor2',
                'email' => 'subcontractor2@jaswalcrops.com',
                'type' => 2,
                'password' => Hash::make('123456789'),
            ],
            [
                'name' => 'Subcontractor3',
                'email' => 'subcontractor3@jaswalcrops.com',
                'type' => 2,
                'password' => Hash::make('123456789'),
            ],
            [
                'name' => 'Subcontractor4',
                'email' => 'subcontractor4@jaswalcrops.com',
                'type' => 2,
                'password' => Hash::make('123456789'),
            ],
        ];

        foreach ($users as $key => $user) {
            User::create($user);
        }
    }
}
