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
        Schema::table('sales_order_detail', function (Blueprint $table) {
            if (Schema::hasColumn('sales_order_detail', 'id_unit')) {
                $table->dropForeign(['id_unit']);
                $table->unsignedBigInteger('id_unit')->nullable()->change();
                $table->foreign('id_unit')->references('id')->on('unit');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_detail', function (Blueprint $table) {
            if (Schema::hasColumn('sales_order_detail', 'id_unit')) {
                $table->dropForeign(['id_unit']);
                $table->unsignedBigInteger('id_unit')->nullable(false)->change();
                $table->foreign('id_unit')->references('id')->on('unit');
            }
        });
    }
};
