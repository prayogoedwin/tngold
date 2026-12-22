<?php

namespace App\Models\Transaksi;

use Illuminate\Database\Eloquent\Model;
use App\Models\Transaksi\TransaksiKategori;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;


class Transaksi extends Model
{
    use SoftDeletes;
    protected $table = 'transaksis';
    protected $fillable = [
        'kode',
        'transaksi_tipe_id',
        'transaksi_kategori_id',
        'tanggal',
        'toko_id',
        'nominal',
        'keterangan',
        'created_by',
        'updated_by',
        'deleted_by'

    ];
    protected $casts = [
        'nominal' => 'integer',
        'toko_id' => 'integer',
        'transaksi_kategori_id' => 'integer',
        'tanggal' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d\TH:i:sP');
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();
            }

            // Auto generate kode
            $t = $model->transaksi_tipe_id == 1 ? 'M' : 'K';
            $p = date('Ym');

            $lastKode = self::withTrashed()
                ->where('transaksi_tipe_id', $model->transaksi_tipe_id)
                ->whereYear('tanggal', date('Y'))
                ->whereMonth('tanggal', date('m'))
                ->where('kode', 'like', $t . $p . '#%')
                ->orderByRaw('CAST(SUBSTRING_INDEX(kode, "#", -1) AS UNSIGNED) DESC')
                ->value('kode');

            $count = $lastKode
                ? ((int) substr($lastKode, strpos($lastKode, '#') + 1)) + 1
                : 1;

            $model->kode = $t . $p . '#' . $count;
        });

        static::created(function ($model) {
            //buat aktivitas
            if (auth()->check()) {
                \App\Models\Aktivitas\Aktivitas::create([
                    'user_id' => $model->created_by,
                    'toko_id' => $model->toko_id,
                    'tipe' => 'creating',
                    'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Transaksi')->first()->id,
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'judul' => $model->createdBy->name . ' membuat transaksi ' . $model->kode,
                    'keterangan' => $model->toko->name . ' . Rp' . number_format($model->nominal, 0, ',', '.'),
                ]);
            }
        });

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
            //buat aktivitas
            if (auth()->check()) {
                \App\Models\Aktivitas\Aktivitas::create([
                    'user_id' => $model->updated_by,
                    'toko_id' => $model->toko_id,
                    'tipe' => 'editing',
                    'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Transaksi')->first()->id,
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'judul' => $model->updatedBy->name . ' mengedit transaksi ' . $model->kode,
                    'keterangan' => $model->toko->name . ' . Rp' . number_format($model->nominal, 0, ',', '.'),
                ]);
            }
        });

        static::deleting(function ($model) {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
            //buat aktivitas
            if (auth()->check()) {
                \App\Models\Aktivitas\Aktivitas::create([
                    'user_id' => $model->deleted_by,
                    'tipe' => 'deleting',
                    'toko_id' => $model->toko_id,
                    'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Transaksi')->first()->id,
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'judul' => $model->deletedBy->name . ' menghapus transaksi ' . $model->kode,
                    'keterangan' => $model->toko->name . ' . Rp' . number_format($model->nominal, 0, ',', '.'),
                ]);
            }
        });
    }

    public function structure()
    {
        return [
            'parent' => null,
            'table' => 'transaksis',
            'title' => 'Transaksi',
            'table_has_actions' => true,
            'table_has_timestamps' => true,
            'index_has_download' => false,

            'columns' => [
                [
                    'name' => 'kode',
                    'data' => 'kode',
                    'display_value' => 'kode',
                    'type' => 'text',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Kode',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'transaksi_kategori_id',
                    'data' => 'transaksi_kategori.name',
                    'display_value' => 'transaksiKategori.name',
                    'type' => 'select',
                    'validation' => 'required|exists:transaksi_kategoris,id',
                    'label' => 'Kategori Transaksi',
                    'options' => TransaksiKategori::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'toko_id',
                    'data' => 'toko.name',
                    'display_value' => 'toko.name',
                    'type' => 'select',
                    'validation' => 'required|exists:tokos,id',
                    'label' => 'Toko',
                    'options' => Toko::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'transaksi_tipe_id',
                    'data' => 'transaksi_tipe.name',
                    'display_value' => 'transaksiTipe.name',
                    'type' => 'select',
                    'validation' => 'nullable|exists:transaksi_tipes,id',
                    'label' => 'Tipe',
                    'options' => TransaksiTipe::all()->pluck('name', 'id')->toArray(),
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],

                [
                    'name' => 'tanggal',
                    'data' => 'tanggal',
                    'display_value' => 'tanggal',
                    'type' => 'date',
                    'validation' => 'required|date',
                    'label' => 'Tanggal',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'nominal',
                    'data' => 'nominal',
                    'display_value' => 'nominal',
                    'type' => 'money',
                    'validation' => 'required|integer|min:0',
                    'label' => 'Nominal',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'keterangan',
                    'data' => 'keterangan',
                    'display_value' => 'keterangan',
                    'type' => 'text',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Keterangan',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
            ]
        ];
    }

    public function transformed()
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'transaksi_tipe_id' => $this->transaksi_tipe_id,
            'type' => $this->transaksiTipe ? $this->transaksiTipe->name : null,
            'tipe' => $this->transaksiTipe ? $this->transaksiTipe->name : null, //fix ambigu
            'transaksi_kategori_id' => $this->transaksi_kategori_id,
            'kategori' => $this->transaksiKategori ? $this->transaksiKategori->name : null,
            'nominal' => $this->nominal,
            'keterangan' => $this->keterangan,
            'toko_id' => $this->toko_id,
            'toko' => $this->toko ? $this->toko : null,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'created_by' => $this->createdBy ? $this->createdBy->name : null,
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            'updated_by' => $this->updatedBy ? $this->updatedBy->name : null,
        ];
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function transaksiTipe()
    {
        return $this->belongsTo(TransaksiTipe::class, 'transaksi_tipe_id');
    }

    public function transaksiKategori()
    {
        return $this->belongsTo(TransaksiKategori::class, 'transaksi_kategori_id');
    }

    public function pembelians()
    {
        return $this->belongsToMany(\App\Models\Pembelian\Pembelian::class, 'transaksi_pembelians', 'transaksi_id', 'pembelian_id');
    }

    public function toko()
    {
        return $this->belongsTo(Toko::class, 'toko_id');
    }

    public function transaksiMasuk()
    {
        // yang type nya 'IN'
        return $this->where('transaksi_tipe_id', 1);
    }

    public function transaksiKeluar()
    {
        // yang type nya 'OUT'
        return $this->where('transaksi_tipe_id', 2);
    }

    public function totalRevenue(int $tokoId)
    {
        //modal tidak termasuk revenue
        //yang transaksi kategori = 1 tidak dihitung

        $saldoMasuk = $this->transaksiMasuk()->where('toko_id', $tokoId)->where('transaksi_kategori_id', '!=', 1)->sum('nominal');
        return $saldoMasuk;
    }

    public function totalRevenueAll()
    {
        $saldoMasuk = $this->transaksiMasuk()->where('transaksi_kategori_id', '!=', 1)->sum('nominal');
        return $saldoMasuk;
    }

    public function currentSaldo(int $tokoId)
    {
        $saldoMasuk = $this->transaksiMasuk()->where('toko_id', $tokoId)->sum('nominal');
        $saldoKeluar = $this->transaksiKeluar()->where('toko_id', $tokoId)->sum('nominal');
        return $saldoMasuk - $saldoKeluar;
    }

    public function currentSaldoAll()
    {
        $saldoMasuk = $this->transaksiMasuk()->sum('nominal');
        $saldoKeluar = $this->transaksiKeluar()->sum('nominal');
        return $saldoMasuk - $saldoKeluar;
    }

    public function getValidationRules(): array
    {
        $structure = $this->structure();

        $rules = [];

        foreach ($structure['columns'] as $column) {
            if (!empty($column['validation'])) {
                $rules[$column['name']] = $column['validation'];
            }
        }

        return $rules;
    }
}
