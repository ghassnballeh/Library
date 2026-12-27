<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowOrderController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;


    Route::post('/register', [UserController::class, 'register']);
    Route::post('/login', [UserController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile',[UserController::class,'profile']);
    Route::post('/logout', [UserController::class, 'logout']);

    // للجميع (مستعير + صاحب مكتبة)
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{id}', [BookController::class, 'show']);
    Route::post('/orders', [BorrowOrderController::class, 'store']);
    Route::get('/my-orders', [BorrowOrderController::class, 'myOrders']);
    Route::patch('/my-orders/{id}/received', [BorrowOrderController::class, 'markReceived']);
    // تقارير الطلبات والكتب
    Route::get('/reports/orders', [BorrowOrderController::class, 'ordersReport']);
    Route::get('/reports/books', [BorrowOrderController::class, 'booksReport']);
    // مفضلة المستخدم
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites/{bookId}', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{bookId}', [FavoriteController::class, 'destroy']); 
    // عرض اشعارات المستخدم         
        Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']); 
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    //الغاء الطلب 
    Route::patch('/my-orders/{id}/cancel', [BorrowOrderController::class, 'cancel']);
    
       // لصاحب المكتبة فقط
    Route::middleware('owner')->group(function () {
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);
      
        Route::put('/books/{id}', [BookController::class, 'update']);
        Route::delete('/books/{id}', [BookController::class, 'destroy']);
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::post('/books', [BookController::class, 'store']);
        Route::get('/orders', [BorrowOrderController::class, 'index']);
        Route::patch('/orders/{id}/payment', [BorrowOrderController::class, 'updatePaymentStatus']);
        Route::patch('/orders/{id}/status', [BorrowOrderController::class, 'updateStatus']);
    });
});