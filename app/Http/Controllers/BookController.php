<?php

namespace App\Http\Controllers;

use App\Http\Requests\storeBookRequest;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function store(storeBookRequest $request)
    {
        $data=$request->validated();
        if($request->hasFile('image'))
        {
          $data['image']=$request->file('image')->store('books','public');
        }
        $book=Book::create($data);
        return response()->json($book,201);
    }
    
    public function getBooksByCategory(int $id)
    {
        $books=Category::findOrFail($id)->books()->where('quantity','>',0)->get();
         return response()->json($books,200);
    }

     public function show($id)
    {
    $book = Book::with('category')->findOrFail($id);
    return response()->json($book, 200);
    }
}
