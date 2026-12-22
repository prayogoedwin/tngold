<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Harga emas sekarang per toko.
     * Data lama (tanpa toko) disalin ke semua toko: toko pertama memakai baris aslinya,
     * toko lain mendapat salinan (beserta histori harganya).
     */
    public function up(): void
    {
        Schema::table('harga_emas', function (Blueprint $table) {
            $table->foreignId('toko_id')->nullable()->after('id')->constrained('tokos')->onDelete('cascade');
            $table->index(['toko_id', 'emas_asal_id', 'kadar_id']);
        });

        $tokoIds = DB::table('tokos')->whereNull('deleted_at')->orderBy('id')->pluck('id');

        if ($tokoIds->isEmpty()) {
            return;
        }

        $firstTokoId = $tokoIds->shift();
        $now = now();

        $hargaLama = DB::table('harga_emas')->whereNull('toko_id')->whereNull('deleted_at')->get();

        foreach ($hargaLama as $harga) {
            foreach ($tokoIds as $tokoId) {
                $row = (array) $harga;
                unset($row['id']);
                $row['toko_id'] = $tokoId;
                $row['created_at'] = $now;
                $row['updated_at'] = $now;

                $newId = DB::table('harga_emas')->insertGetId($row);

                $histories = DB::table('harga_emas_histories')
                    ->where('harga_emas_id', $harga->id)
                    ->whereNull('deleted_at')
                    ->get();

                foreach ($histories as $history) {
                    $h = (array) $history;
                    unset($h['id']);
                    $h['harga_emas_id'] = $newId;
                    DB::table('harga_emas_histories')->insert($h);
                }
            }
        }

        DB::table('harga_emas')->whereNull('toko_id')->update(['toko_id' => $firstTokoId]);
    }

    public function down(): void
    {
        Schema::table('harga_emas', function (Blueprint $table) {
            $table->dropForeign(['toko_id']);
            $table->dropIndex(['toko_id', 'emas_asal_id', 'kadar_id']);
            $table->dropColumn('toko_id');
        });
    }
};
