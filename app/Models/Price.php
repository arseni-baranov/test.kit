<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Price extends Model
{
    public $incrementing = false;
    protected $primaryKey = null;
    protected $fillable = [
        'product_id', 'region_id', 'purchase_price', 'sale_price', 'discount_price'
    ];
}
