<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
  protected $fillable = [
    'category_id',
    'name',
    'author',
    'quantity',
    'price',
    'description',
    'image',
];

public function category()
{
    return $this->belongsTo(Categorie::class,'category_id');
} 
public function favorites()
{
    return $this->hasMany(Favorite::class); 
}

}