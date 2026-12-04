<?php

namespace App\Http\Controllers;

use App\Http\Requests\storeBookRequesr;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function store(storeBookRequesr $request)
    {
        $book=Book::create($request->validated());
        return response()->json($book,201);
    }
    public function getBooksByCategory(int $id)
    {
        $books=Category::findOrFail($id)->books;
         return response()->json($books,200);
    }
    
}
