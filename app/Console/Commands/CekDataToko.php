<?php

namespace App\Console\Commands;

use App\Models\Toko;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Cek konsistensi data toko: admin yang terdaftar di lebih dari satu toko
 * (API memakai toko pertama user, jadi saldo di aplikasi bisa beda dengan web),
 * dan ringkasan saldo per toko untuk dibandingkan dengan aplikasi.
 *
 *   php artisan toko:cek-data
 */
class CekDataToko extends Command
{
    protected $signature = 'toko:cek-data';

    protected $description = 'Cek admin yang terdaftar di lebih dari satu toko dan ringkasan saldo per toko';

    public function handle(): int
    {
        $this->info('1. Admin yang terdaftar di lebih dari satu toko');

        $duplikat = User::has('tokos', '>', 1)->with('tokos:id,name')->get();

        if ($duplikat->isEmpty()) {
            $this->line('   OK, setiap admin hanya terdaftar di satu toko.');
        } else {
            $this->table(
                ['User ID', 'Nama', 'Email', 'Toko (yang dipakai API = pertama)'],
                $duplikat->map(fn(User $u) => [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->tokos->map(fn($t) => "#{$t->id} {$t->name}")->implode(', '),
                ])
            );
            $this->warn('   Hapus admin dari toko yang salah lewat menu Toko > Edit > Admins.');
        }

        $this->newLine();
        $this->info('2. Saldo per toko (bandingkan dengan aplikasi)');

        $this->table(
            ['Toko ID', 'Nama', 'Admin', 'Saldo'],
            Toko::with('users:id,name')->orderBy('id')->get()->map(fn(Toko $t) => [
                $t->id,
                $t->name,
                $t->users->pluck('name')->implode(', ') ?: '-',
                'Rp ' . number_format($t->currentSaldo(), 0, ',', '.'),
            ])
        );

        return $duplikat->isEmpty() ? self::SUCCESS : self::FAILURE;
    }
}
