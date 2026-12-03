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
        Schema::create('aktivitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('toko_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('tipe'); // ['Login', 'Creating', 'Editing', 'Deleting']
            $table->foreignId('aktivitas_table_id')->constrained('aktivitas_tables')->onDelete('cascade');
            $table->integer('data_id')->nullable(); // ID of the record being acted upon
            $table->timestamp('waktu')->useCurrent();
            $table->string('judul');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aktivitas');
    }
};
