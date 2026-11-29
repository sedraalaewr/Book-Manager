<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Programming',
            'Computer Science',
            'Databases',
            'History',
            'Science',
            'Novels',
            'Literature',
            'Self Development',
            'Mathematics',
            'Psychology',
        ];

        foreach ($categories as $category) {
            Category::Create([
                'name' => $category
        ]);
             }    
             
    }
}
