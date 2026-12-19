<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class borrow_order_item extends Model
{
    protected $table = 'borrow_order_items';

    protected $fillable = [
        'order_id',
        'book_id',
        'quantity',
        'return_date',
        'returned_at',
    ];

    public function borrowing()
    {
        return $this->belongsTo(BorrowOrder::class, 'order_id');
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}