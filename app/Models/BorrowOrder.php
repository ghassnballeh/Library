<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowOrder extends Model
{
   protected $fillable = [
    'user_id',
    'status',
    'payment_status',
    'payment_details',
    'location',
];

    public function user()
      {
        return $this->belongsTo(User::class);
      }

    public function items()
     {
       return $this->hasmany(borrow_order_item::class ,'order_id');
     }
}
