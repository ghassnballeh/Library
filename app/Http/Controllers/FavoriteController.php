<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{

    public function index(Request $request): JsonResponse
    {
        $books = Book::with('category')
            ->whereIn('id', Favorite::where('user_id', $request->user()->id)->pluck('book_id'))
            ->get();

        return response()->json([
            'success' => true,
            'favorites' => $books,
        ], 200);
    }
    
    public function store(Request $request, string $bookId): JsonResponse
    {
        Book::findOrFail($bookId);

        Favorite::firstOrCreate([
            'user_id' => $request->user()->id,
            'book_id' => $bookId,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Added to favorites',
        ], 201);
    }

    public function destroy(Request $request, string $bookId): JsonResponse
    {
        Favorite::where('user_id', $request->user()->id)
            ->where('book_id', $bookId)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Removed from favorites',
        ], 200);
    }
}