<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\SalesOrderDetail;

class StockOut extends Model
{
    use HasFactory;

    protected $table = 'stock_out';

    protected $fillable = [
        'tanggal',
        'jenis_kepiting',
        'jumlah',
        'keterangan',
        'id_sales_order_detail',
    ];

    protected $appends = [
        'jumlah_unit',
        'jumlah_with_unit',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
    ];

    public function getJumlahUnitAttribute()
    {
        return 'kg';
    }

    public function getJumlahWithUnitAttribute()
    {
        return $this->jumlah !== null ? $this->jumlah.' kg' : null;
    }

    public function salesOrderDetail()
    {
        return $this->belongsTo(SalesOrderDetail::class, 'id_sales_order_detail');
    }
}
