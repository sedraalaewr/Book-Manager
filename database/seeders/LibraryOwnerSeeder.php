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
         $owner = User::firstOrNew(['phone' => '0999999999']);

        $owner->forceFill([
            'name'     => 'Library Owner',
            'password' => 'Owner@123456', 
            'role'     => 'admin',
        ])->save();
    }
}
   