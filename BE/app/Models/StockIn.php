<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockIn extends Model
{
    use HasFactory;

    protected $table = 'stock_in';

    protected $fillable = [
        'tanggal',
        'jenis_kepiting',
        'jumlah',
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
}
