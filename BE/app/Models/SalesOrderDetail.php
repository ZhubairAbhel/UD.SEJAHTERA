<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrderDetail extends Model
{
    protected $table = 'sales_order_detail';

    protected $fillable = [
        'id_sales_order',
        'id_unit',
        'qty',
        'price',
        'jenis_kepiting',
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

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrder::class, 'id_sales_order');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit');
    }

    public function stockOutEntries()
    {
        return $this->hasMany(StockOut::class, 'id_sales_order_detail');
    }
}
