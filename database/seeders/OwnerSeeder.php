<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            [  'phone' => '0999999999'],
            [
                'name' => 'owner',
                'password' => Hash::make('12345678'),
                'role' => 'owner',
            ]
        );
    }
}