<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use Illuminate\Http\Request;
use App\Models\Book;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Categories fetched successfully',
            'data' => Categorie::all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50|unique:categories,name',
        ], [
            'name.unique' => 'Category already exists',
        ]);

        $category = Categorie::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Category added successfully',
            'data' => $category,
        ], 201);
    }
        // حذف تصنيف
    public function destroy(string $id)
    {
        $category = Categorie::findOrFail($id);

        if (Book::where('category_id', $category->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن حذف تصنيف يحتوي على كتب',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted successfully',
        ]);
    }
}