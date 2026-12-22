<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
   public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        $books = $user->favoriteBooks()
            ->with('category:id,name')
            ->latest('favorites.created_at')
            ->get();

        return response()->json($books);
    }

    public function store(Book $book)
    {
        /** @var User $user */
        $user = Auth::user();

        $user->favoriteBooks()->syncWithoutDetaching([$book->id]);

        return response()->json(['message' => 'Book added to favorites.']);
    }

    public function destroy(Book $book)
    {
        /** @var User $user */
        $user = Auth::user();

        $user->favoriteBooks()->detach($book->id);

        return response()->json(['message' => 'Book removed from favorites.']);
    }
}
