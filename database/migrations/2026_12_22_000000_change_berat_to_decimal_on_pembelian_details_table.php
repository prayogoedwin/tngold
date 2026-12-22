<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Berat (gram) disimpan presisi 3 desimal (= 1 miligram), mis. 0.125,
     * menggantikan float yang bisa tersimpan 0.100000001.
     */
    public function up(): void
    {
        Schema::table('pembelian_details', function (Blueprint $table) {
            $table->decimal('berat', 10, 3)->change();
        });
    }

    public function down(): void
    {
        Schema::table('pembelian_details', function (Blueprint $table) {
            $table->float('berat')->change();
        });
    }
};
