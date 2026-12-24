<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductSearchService 
{
    public function search(array $criteria)
    {
        $query = Product::query()->with('category');

        foreach($criteria['keywords'] as $keyword) {
            $keyword = trim($keyword);

            if(empty($keyword)) {
                continue;
            }

            $query->where(function (Builder $query) use ($keyword) {
                $query->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhereHas('category', function (Builder $categoryQuery) use ($keyword) {
                        $categoryQuery->where('name', 'like', "%{$keyword}%");
                    });
            });

        }
        
        if(!empty($criteria['color'])) {
            $color = trim($criteria['color']);
            $query->where(function (Builder $query) use ($color) {
                $query->where('title', 'like', "%{$color}%")
                    ->orWhere('description', 'like', "%{$color}%");
            });
        }

        if(!empty($criteria['brand'])) {
            $brand = trim($criteria['brand']);
            $query->where(function (Builder $query) use ($brand) {
                $query->where('title', 'like', "%{$brand}%")
                    ->orWhere('description', 'like', "%{$brand}%");
            });
        }

        if(!empty($criteria['min_price'])) {
            $query->where('price', '>=', $criteria['min_price']);
        }

        if(!empty($criteria['max_price'])) {
            $query->where('price', '<=', $criteria['max_price']);
        }

        return $query->latest()->paginate(10);
    }
}
