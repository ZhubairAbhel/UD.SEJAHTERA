<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderDetail extends Model
{
    protected $table = 'purchase_order_detail';

    protected $fillable = [
        'id_purchase_order',
        'id_unit',
        'vendor',
        'qty',
        'cost_price',
        'total_price',
    ];

    protected $appends = [
        'qty_unit',
        'qty_with_unit',
    ];

    public function getQtyUnitAttribute()
    {
        return 'kg';
    }

    public function getQtyWithUnitAttribute()
    {
        return $this->qty !== null ? $this->qty.' kg' : null;
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'id_purchase_order');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit');
    }
}
