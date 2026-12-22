<?php

namespace App\Services;

use App\Models\HargaEmas\HargaEmas;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Perhitungan detail pembelian emas (berat dalam gram, harga per gram).
 *
 * - Berat boleh desimal / di bawah 1 gram (mis. 0,5 atau 0.125), presisi 3 desimal (1 mg).
 * - Harga per satuan selalu diambil dari master Harga Emas milik toko pembelian, bukan dari client.
 * - Total harga dihitung di server: round(berat x harga per gram).
 */
class PembelianCalculator
{
    public const BERAT_DECIMALS = 3;

    /**
     * Ubah "0,5" -> 0.5 dan bulatkan ke 3 desimal. Nilai non-angka dikembalikan apa adanya
     * supaya tetap ditolak oleh validasi `numeric`.
     */
    public static function normalizeBerat(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = str_replace(',', '.', trim($value));
        }

        return is_numeric($value) ? round((float) $value, self::BERAT_DECIMALS) : $value;
    }

    /**
     * Normalisasi details.*.berat pada request sebelum validasi.
     */
    public static function normalizeRequest(Request $request): void
    {
        $details = $request->input('details');

        if (!is_array($details)) {
            return;
        }

        foreach ($details as $i => $detail) {
            if (is_array($detail) && array_key_exists('berat', $detail)) {
                $details[$i]['berat'] = self::normalizeBerat($detail['berat']);
            }
        }

        $request->merge(['details' => $details]);
    }

    public static function hitungTotal(float $hargaPerSatuan, float $berat): int
    {
        return (int) round($hargaPerSatuan * $berat);
    }

    /**
     * Isi satuan, jumlah, harga_per_satuan dan total_harga tiap detail dari Harga Emas toko tsb.
     *
     * @throws ValidationException jika berat <= 0 atau harga emas toko tidak ditemukan
     */
    public static function fillDetails(array $details, ?int $tokoId): array
    {
        foreach ($details as $i => $detail) {
            $berat = round((float) ($detail['berat'] ?? 0), self::BERAT_DECIMALS);

            if ($berat <= 0) {
                throw ValidationException::withMessages([
                    "details.$i.berat" => 'Berat harus lebih dari 0 gram.',
                ]);
            }

            $hargaEmas = HargaEmas::where('toko_id', $tokoId)
                ->where('emas_asal_id', $detail['emas_asal_id'] ?? null)
                ->where('kadar_id', $detail['kadar_id'] ?? null)
                ->first();

            if (!$hargaEmas) {
                throw ValidationException::withMessages([
                    "details.$i.emas_asal_id" => 'Harga emas untuk emas asal & kadar ini belum diatur di toko ini.',
                ]);
            }

            $details[$i]['berat'] = $berat;
            $details[$i]['jumlah'] = $hargaEmas->jumlah;
            $details[$i]['satuan'] = $hargaEmas->satuan;
            $details[$i]['harga_per_satuan'] = $hargaEmas->harga_beli;
            $details[$i]['total_harga'] = self::hitungTotal((float) $hargaEmas->harga_beli, $berat);
        }

        return $details;
    }

    public static function totalHarga(array $details): int
    {
        return (int) collect($details)->sum('total_harga');
    }
}
