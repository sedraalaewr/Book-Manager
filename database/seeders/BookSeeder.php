<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
     public function run(): void
    {
        // [category, title, author, quantity, price]
        $books = [
            ['Sciences', 'On the Origin of Species', 'Charles Darwin', 3, 1.5],
            ['Sciences', 'Relativity', 'Albert Einstein', 4, 2],
            ['Literature', 'Hamlet', 'William Shakespeare', 5, 1],
            ['Literature', 'The Prophet', 'Kahlil Gibran', 6, 2.5],
            ['Art', 'A Treatise on Painting', 'Leonardo da Vinci', 3, 1.5],
            ['Art', 'The Book of Tea', 'Okakura Kakuzo', 4, 2],
            ['History', 'The Histories', 'Herodotus', 5, 1],
            ['History', 'The Muqaddimah', 'Ibn Khaldun', 6, 2.5],
            ['Novels', 'Pride and Prejudice', 'Jane Austen', 3, 1.5],
            ['Novels', 'Les Miserables', 'Victor Hugo', 4, 2],
            ['Cooking', 'Household Management', 'Isabella Beeton', 5, 1],
            ['Cooking', 'The Physiology of Taste', 'Brillat-Savarin', 6, 2.5],
            ['Education', 'Emile', 'Jean-Jacques Rousseau', 3, 1.5],
            ['Education', 'Democracy and Education', 'John Dewey', 4, 2],
        ];

        foreach ($books as $i => [$categoryName, $title, $author, $quantity, $price]) {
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

            $path = sprintf('books/book%02d.jpg', $i + 1);

            // ننزّل الغلاف فقط إذا مو محفوظ
            if (! Storage::disk('public')->exists($path)) {
                $content = $this->cover($title, $author);

                if ($content) {
                    Storage::disk('public')->put($path, $content);
                }
            }

            if (Storage::disk('public')->exists($path)) {
                $book->image = $path;
            } else {
                $this->command->warn("No cover downloaded for: $title");
            }

            $book->save();
        }
    }

    private function cover(string $title, string $author): ?string
    {
        try {
            $id = Http::timeout(20)
                ->get('https://openlibrary.org/search.json', [
                    'title'  => $title,
                    'author' => $author,
                    'fields' => 'cover_i',
                    'limit'  => 5,
                ])
                ->throw()
                ->collect('docs')
                ->pluck('cover_i')
                ->filter()
                ->first();

            if (! $id) {
                return null;
            }

            return Http::timeout(30)
                ->get("https://covers.openlibrary.org/b/id/$id-L.jpg")
                ->throw()
                ->body();
        }  catch (\Throwable $e) {
    $this->command->error($e->getMessage());
    return null;
}
    }
}

