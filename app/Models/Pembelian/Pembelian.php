<?php

namespace App\Models\Pembelian;

use App\Models\Pembelian\PembelianDetail;
use App\Models\Toko;
use App\Models\Transaksi\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Pembelian extends Model
{
    use SoftDeletes;
    protected $table = 'pembelians';
    protected $fillable = [
        'no_invoice',
        'nama_pembeli',
        'no_hp_pembeli',
        'keterangan',
        'status',
        'tanggal',
        'admin_can_edit',
        'created_by',
        'updated_by',
        'deleted_by',
    ];
    protected $casts = [
        'tanggal' => 'datetime',
        'admin_can_edit' => 'boolean',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();

                //format no_invoice = P[tahun][bulan]#[id]
                $no_invoice = 'temp';
                $model->no_invoice = $no_invoice;
            }
        });
        static::created(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();

                //format no_invoice = P[tahun][bulan]#[id]
                $no_invoice = 'P' . now()->format('Ym') . '#' . $model->id;
                $model->no_invoice = $no_invoice;
                $model->save();
            }
            //buat aktivitas
            \App\Models\Aktivitas::create([
                'user_id' => $model->created_by,
                'tipe' => 'creating',
                'database' => 'pembelians',
                'data_id' => $model->id,
                'waktu' => now(),
                'keterangan' => $model->createdBy->name . ' membuat pembelian ' . $model->no_invoice,
            ]);
        });


        

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
            //buat aktivitas
            $user = auth()->user();
            \App\Models\Aktivitas::create([
                'user_id' => $model->updated_by,
                'tipe' => 'editing',
                'database' => 'pembelians',
                'data_id' => $model->id,
                'waktu' => now(),
                'keterangan' => $user->name . ' mengedit pembelian ' . $model->no_invoice,
            ]);
        });
        


        static::deleting(function ($model) {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
            //buat aktivitas
            $user = auth()->user();
            \App\Models\Aktivitas::create([
                'user_id' => $model->deleted_by,
                'tipe' => 'deleting',
                'database' => 'pembelians',
                'data_id' => $model->id,
                'waktu' => now(),
                'keterangan' => $user->name . ' menghapus pembelian ' . $model->no_invoice,
            ]);
        });
    }

    public function structure()
    {
        return [
            'parent' => null,
            'table' => 'pembelians',
            'title' => 'Pembelian',
            'table_has_actions' => true,
            'table_has_timestamps' => true,
            'index_has_download' => false,

            'columns' => [
                [
                    'name' => 'no_invoice',
                    'data' => 'no_invoice',
                    'display_value' => 'no_invoice',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'No Invoice',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'nama_pembeli',
                    'data' => 'nama_pembeli',
                    'display_value' => 'nama_pembeli',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Nama Pembeli',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],[
                    'name' => 'no_hp_pembeli',
                    'data' => 'no_hp_pembeli',
                    'display_value' => 'no_hp_pembeli',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'No HP Pembeli',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'tanggal',
                    'data' => 'tanggal',
                    'display_value' => 'tanggal',
                    'type' => 'date',
                    'default' => now(),
                    'validation' => 'required|date',
                    'label' => 'Tanggal',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'admin_can_edit',
                    'data' => 'admin_can_edit',
                    'display_value' => 'admin_can_edit',
                    'type' => 'checkbox',
                    'validation' => 'nullable|boolean',
                    'label' => 'Admin Can Edit',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                
                [
                    'name' => 'status',
                    'data' => 'status',
                    'display_value' => 'status',
                    'type' => 'enum',
                    'validation' => 'required|in:draft,completed,cancelled',
                    'label' => 'Status',
                    'options' => ['draft', 'completed', 'cancelled'],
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
                    'inTable' => true,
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
            'no_invoice' => $this->no_invoice,
            'nama_pembeli' => $this->nama_pembeli,
            'no_hp_pembeli' => $this->no_hp_pembeli,
            'status' => $this->status,
            'keterangan' => $this->keterangan,
            'admin_can_edit' => $this->admin_can_edit,
            'total_harga' => $this->totalHarga(),
            'total_berat' => $this->totalBerat(),
            'created_at' => $this->created_at,
            'created_by' => $this->createdBy->name ?? null,
            'updated_at' => $this->updated_at,
            'updated_by' => $this->updatedBy->name ?? null,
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

    public function details()
    {
        return $this->hasMany(PembelianDetail::class, 'pembelian_id');
    }

    public function totalHarga()
    {
        return (float) $this->details()->sum('total_harga');
    }

    public function totalBerat()
    {
        return (float) $this->details()->sum('berat');
    }

    public function getCountDetailString()
    {
        return (string) $this->details()->count() . ' items';
    }

    public function transaksi()
    {
        return $this->belongsToMany(Transaksi::class, 'transaksi_pembelians', 'pembelian_id', 'transaksi_id');
    }
    public function transaksiOne()
    {
        return $this->belongsToMany(Transaksi::class, 'transaksi_pembelians', 'pembelian_id', 'transaksi_id')->first();
    }

    // Model untuk tabel pivot pembelian - toko
    public function toko()
    {
        return $this->belongsToMany(Toko::class, 'pembelian_tokos', 'pembelian_id', 'toko_id');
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
