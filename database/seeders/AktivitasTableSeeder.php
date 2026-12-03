<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Aktivitas\AktivitasTable;

class AktivitasTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Pembelian'
            ],
            [
                'name' => 'Transaksi'
            ],
            [
                'name' => 'Master'
            ],
            [
                'name' => 'Authentication'
            ]
        ];

        foreach ($data as $item) {
            AktivitasTable::create($item);
        }
    }
}
