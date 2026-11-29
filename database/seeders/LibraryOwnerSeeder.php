<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LibraryOwnerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         User::updateOrCreate(
            ['phone' => '0999999999'],
            [
                'name' => 'Library Owner',
                'password' => Hash::make('Owner@123456'),
                'role' => 'library_owner',
            ]
         );
    }
}
