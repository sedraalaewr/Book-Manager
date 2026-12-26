<?php

namespace App\Http\Controllers;

use App\Http\Requests\storeBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

        $book->forceFill([
            'available_quantity'=>$data['quantity']
        ])->save();
        
        return response()->json($book,201);
    }

    public function update(UpdateBookRequest $request,int $id)
    {
        $validated=$request->validated();
        if (empty($validated)) {
            return response()->json([
                'message' => 'No valid fields provided for update.',
            ], 422);
        }

         $book=Book::find($id);
         if (!$book) {
            return response()->json([
                'message' => 'Book not found.',
            ], 404);
        }
        $oldImage = null;

        if ($request->hasFile('image')) {
            $oldImage = $book->image;
            $validated['image'] = $request->file('image')->store('books', 'public');
           }

        $book = DB::transaction(function () use ($book, $validated) {
            
            if (array_key_exists('quantity', $validated)) {
            $oldQuantity = (int) $book->quantity;
            $newQuantity = (int) $validated['quantity'];
            $diff = $newQuantity - $oldQuantity;

            $currentAvailable = (int) ($book->available_quantity ?? $oldQuantity);
            $book->forceFill([
            'available_quantity'=>max(
                0,
                min($newQuantity, $currentAvailable + $diff)
            )
             ])->save(); 
         }
            $book->update($validated);
            return $book->fresh(['category']); 
        });
        if ($oldImage) {
        Storage::disk('public')->delete($oldImage);
       }
        return response()->json([
            'message' => 'Book updated successfully.',
            'data'    => $book,
        ], 200);
    }

    public function destroy(int $id)
    {
        $book=Book::find($id);
         if (!$book) {
            return response()->json([
                'message' => 'Book not found.',
            ], 404);
        }

        if($book->orderItems()->exists()){

           return response()->json(['message'=>'can not delete this Book '] ,409 );
        }

        $book->delete();
        return response()->json(['message'=>'Book deleted successfully '] ,200 );

    }

    public function getBooksByCategory(int $id)
    {
        $books=Category::findOrFail($id)->books()->where('available_quantity','>',0)->get();
         return response()->json($books,200);
    }

     public function show(int $id)
    {
    $book = Book::with('category')->findOrFail($id);
    return response()->json($book, 200);
    }

    public function all()
    {
    $book = Book::all();
    return response()->json($book, 200);
    }

    public function search(Request $request)
    {
    $data = $request->validate([
        'input' => ['nullable', 'string', 'max:100'],
       
    ]);

    $books = Book::query()
        ->with('category:id,name')
        ->search($data['input'] ?? '')
        ->paginate(20);
 
        return BookResource::collection($books);
    }


}
