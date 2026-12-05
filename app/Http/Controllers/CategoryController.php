<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request)
    {
    $category = Category::create($request->validated());
    return response()->json($category, 201);
    }

   public function index()
   {
    return response()->json(Category::all(), 200);
   }
}
