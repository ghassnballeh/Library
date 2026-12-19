<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use Illuminate\Http\Request;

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
}