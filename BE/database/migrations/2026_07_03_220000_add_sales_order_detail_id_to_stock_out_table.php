<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stock_out', function (Blueprint $table) {
            $table->unsignedBigInteger('id_sales_order_detail')->nullable()->after('keterangan');
            $table->index('id_sales_order_detail');
            $table->foreign('id_sales_order_detail')
                ->references('id')
                ->on('sales_order_detail')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_out', function (Blueprint $table) {
            $table->dropForeign(['id_sales_order_detail']);
            $table->dropIndex(['id_sales_order_detail']);
            $table->dropColumn('id_sales_order_detail');
        });
    }
};
