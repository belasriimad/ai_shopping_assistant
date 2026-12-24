<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description', 'price', 'category_id', 'image'])]
class Product extends Model
{
    //
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
