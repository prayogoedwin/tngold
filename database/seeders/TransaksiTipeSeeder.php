<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Transaksi\TransaksiTipe;

class TransaksiTipeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'IN',
                
            ],
            [
                'name' => 'OUT',
            ],
            
        ];

        // add created_by and updated_by fields
        $userId = 1;
        foreach ($data as &$d) {
            $d['created_by'] = $userId;
            $d['updated_by'] = $userId;
        }

        \App\Models\Transaksi\TransaksiTipe::insert($data);
    }
}
