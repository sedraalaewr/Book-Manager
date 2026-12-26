<?php

namespace Database\Seeders;

use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
       $user= User::updateOrCreate(
            ['phone' => '0944445555'],
            [
                'name' => 'zena altayar',
                'address' =>'Damascus, Syria',
                'password' => Hash::make('12345678'),
                'role' => 'user',
            ]
        );
        $user->wallet()->create(['balance'=>1000]);


        $order = $user->orders()->create([
            'location' => 'Damascus, Syria',
            'payment_info' => 'wallet',
            'total_price' => 150,
            'status' => 'preparing',
            'payment_status' => 'paid',
        ]);

        $order->items()->create([
            'book_id' => 1,
            'quantity' => 3,
            'number_of_days' => 5,
            'price' => 10,
        ]);

        $order = $user->orders()->create([
           'location' => 'Damascus, Syria',
            'payment_info' => 'wallet',
            'total_price' => 120,
            'status' => 'preparing',
            'payment_status' => 'paid',
        ]);

        $order->items()->create([
            'book_id' => 3,
            'quantity' => 1,
            'number_of_days' => 2,
            'price' => 60,
        ]);

        $order = $user->orders()->create([
           'location' => 'Damascus, Syria',
            'payment_info' => 'wallet',
            'total_price' => 200,
            'status' => 'preparing',
            'payment_status' => 'paid',
        ]);

        $order->items()->create([
            'book_id' => 4,
            'quantity' => 2,
            'number_of_days' => 2,
            'price' => 50,
        ]);


        
       

    }

}
