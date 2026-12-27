<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\borrow_order_item;

class BookController extends Controller
{
    // Display all books
   public function index(Request $request): JsonResponse
{
    $books = Book::with('category')
        ->when($request->category_id, function ($q, $categoryId) {
            $q->where('category_id', $categoryId);
        })
        ->when($request->search, function ($q, $search) {
            $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($c) use ($search) {
                      $c->where('name', 'like', "%{$search}%");
                  });
            });
        })
        ->get();

    return response()->json([
        'success' => true,
        'books' => $books
    ], 200);
}

    // Add a new book
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'author' => 'required|string|max:255',
            'quantity' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $book = Book::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Book added successfully',
            'book' => $book
        ], 201);
    }

    // Display one book
    public function show(string $id): JsonResponse
    {
        $book = Book::with('category')->find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Book not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'book' => $book
        ], 200);
    }
        // تعديل كتاب
    public function update(Request $request, string $id): JsonResponse
    {
        $book = Book::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'author' => 'sometimes|required|string|max:255',
            'quantity' => 'sometimes|required|integer|min:0',
            'price' => 'sometimes|required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $book->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Book updated successfully',
            'book' => $book->load('category'),
        ], 200);
    }
        // حذف كتاب
    public function destroy(string $id): JsonResponse
    {
        $book = Book::findOrFail($id);

        if (borrow_order_item::where('book_id', $book->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن حذف كتاب موجود ضمن طلبات استعارة',
            ], 422);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Book deleted successfully',
        ], 200);
    }
}