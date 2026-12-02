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
        Schema::create('pembelian_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelian_id')->nullable()->constrained('pembelians')->onDelete('cascade'); //bisa nullable dulu
            $table->foreignId('emas_asal_id')->constrained('harga_emas_emas_asal')->onDelete('cascade');
            $table->foreignId('kadar_id')->constrained('harga_emas_kadars')->onDelete('cascade');
            $table->string('satuan');
            $table->integer('jumlah');
            $table->integer('harga_per_satuan');
            $table->float('berat');
            $table->integer('total_harga');
            $table->text('keterangan')->nullable();

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('deleted_by')->nullable()->constrained('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembelian_details');
    }
};
