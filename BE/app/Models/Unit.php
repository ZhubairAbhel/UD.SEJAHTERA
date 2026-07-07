<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $table = 'unit';

    protected $fillable = [
        'id_product_type',
        'unit_name',
        'price',
        'cost_price',
        'stock',
        'min_stock',
    ];

    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'id_product_type');
    }

    public function product()
    {
        return $this->productType->product; // Optional helper jika ingin akses langsung
    }

    public function purchaseOrderDetail()
    {
        return $this->hasMany(PurchaseOrderDetail::class, 'id_unit');
    }
}
