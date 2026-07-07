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
            if (! Schema::hasColumn('sales_order_detail', 'jenis_kepiting')) {
                $table->string('jenis_kepiting', 10)->nullable()->after('price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_detail', function (Blueprint $table) {
            if (Schema::hasColumn('sales_order_detail', 'jenis_kepiting')) {
                $table->dropColumn('jenis_kepiting');
            }
        });
    }
};
