<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        // [category, title, author, quantity, price, cover]
        $books = [
            ['Sciences', 'The Science Book', 'Adam Carter', 5, 2.5, 'science-book.jpg'],
            ['Sciences', 'Science Notebook', 'Cahaya Dewi', 4, 1, 'science-notebook.jpg'],
            ['Sciences', 'Science Lab Notebook', 'Lina Hadded', 4, 1, 'science-lab-notebook.jpg'],
            ['Literature', 'Hamlet', 'William Shakespeare', 5, 1.5, 'hamlet.jpg'],
            ['Literature', 'The Sorrows of Young Werther', 'Johann Wolfgang von Goethe', 4, 1.5, 'werther.jpg'],
            ['Literature', 'The Great Gatsby', 'F. Scott Fitzgerald', 6, 2, 'great-gatsby.jpg'],
            ['Literature', 'The Volcano Lover', 'Susan Sontag', 3, 2, 'volcano-lover.jpg'],
            ['Literature', 'Clam Down', 'Anelise Chen', 3, 2, 'clam-down.jpg'],
            ['Art', 'The Penguin Modern Classics Book', 'Henry Eliot', 3, 2.5, 'penguin-classics.jpg'],
            ['History', 'Sin Eater', 'Megan Campisi', 4, 2, 'sin-eater.jpg'],
            ['Novels', 'Searching for Her', 'Jackson Clear', 4, 1.5, 'searching-for-her.jpg'],
            ['Novels', 'The Faithful Dark', 'Cate Baumer', 3, 2, 'faithful-dark.jpg'],
            ['Novels', 'Knowing What We Know', 'Jack Marrison', 5, 1, 'knowing.jpg'],
            ['Novels', 'My Father, the Panda Killer', 'Jamie Jo Hoang', 4, 1.5, 'panda-killer.jpg'],
            ['Novels', 'The Kingdom', 'Olivia Wilson', 5, 1.5, 'kingdom.jpg'],
            ['Novels', 'When the Doves Disappeared', 'Sofi Oksanen', 3, 2, 'doves.jpg'],
            ['Novels', 'The Moonfall Crown', 'Lyra Vale', 6, 2.5, 'moonfall-crown.jpg'],
            ['Novels', 'Farewell, New York', 'Tianshi Sun', 4, 1.5, 'farewell-new-york.jpg'],
            ['Novels', 'Saga', 'Brian K. Vaughan', 3, 1, 'saga.jpg'],
            ['Novels', 'The Gold Keepers', 'Elizabeth Falkenberg', 4, 2, 'gold-keepers.jpg'],
            ['Novels', 'The Ashen Crown', 'Elara Vance', 5, 2, 'ashen-crown.jpg'],
            ['Novels', 'Soil', 'Jamie Kornegay', 3, 1.5, 'soil.jpg'],
            ['Novels', 'Beyond the Ocean Door', 'Amisha Sathi', 4, 1.5, 'ocean-door.jpg'],
            ['Cooking', 'Half Baked Harvest', 'Tieghan Gerard', 5, 2.5, 'half-baked-harvest.jpg'],
            ['Cooking', 'My Recipe Book', 'Sara Nasser', 4, 1, 'my-recipe-book.jpg'],
            ['Cooking', 'Baking Recipe', 'Isabel Mercado', 4, 1.5, 'baking-recipe.jpg'],
            ['Cooking', 'Cook Book', 'John Smith', 5, 1.5, 'cook-book.jpg'],
            ['Cooking', 'Delicious Home Cooking', 'Mark Patterson', 6, 2, 'home-cooking.jpg'],
            ['Education', 'Activity Books for Kids', 'Kate', 6, 1, 'activity-books.jpg'],
        ];

        foreach ($books as [$categoryName, $title, $author, $quantity, $price, $cover]) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            $book = Book::firstOrNew(['title' => $title]);

            if (! $book->exists) {
                $book->fill([
                    'category_id'        => $category->id,
                    'author'             => $author,
                    'quantity'           => $quantity,
                    'available_quantity' => $quantity,
                    'reserved_quantity'  => 0,
                    'price'              => $price,
                    'description'        => "$title by $author.",
                ]);
            }

            $source = database_path("seeders/covers/$cover");

            if (file_exists($source)) {
                Storage::disk('public')->put("books/$cover", file_get_contents($source));
                $book->image = "books/$cover";
            } else {
                $this->command->warn("Cover not found: $cover");
            }

            $book->save();
        }
    }
}
