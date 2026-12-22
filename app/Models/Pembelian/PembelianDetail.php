<?php

namespace App\Models\Pembelian;

use App\Models\HargaEmas\HargaEmasEmasAsal;
use App\Models\HargaEmas\HargaEmasKadar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PembelianDetail extends Model
{
    use SoftDeletes;
    protected $table = 'pembelian_details';
    protected $fillable = [
        'pembelian_id',
        'emas_asal_id',
        'kadar_id',
        'satuan',
        'jumlah',
        'harga_per_satuan', ////harga beli per jumlah/satuan
        'berat',
        'total_harga', // total harga = berat * harga_per_satuan
        'keterangan',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'berat' => 'float', // kolom decimal(10,3) -> tetap angka di JSON API
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime'
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();
            }
        });
        

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });

        static::deleting(function ($model) {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
        });
    }

    public function structure()
    {
        return [
            'parent' => 'pembelians',
            'table' => 'pembelian-details',
            'title' => 'Pembelian Detail',
            'table_has_actions' => true,
            'table_has_timestamps' => true,
            'index_has_download' => false,

            'columns' => [
                [
                    'name' => 'emas_asal_id',
                    'data' => 'emas_asal_id',
                    'display_value' => 'emas_asal_id',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Emas Asal',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'kadar_id',
                    'data' => 'kadar_id',
                    'display_value' => 'kadar_id',
                    'type' => 'integer',
                    'validation' => 'required|integer|min:0',
                    'label' => 'Kadar',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'satuan',
                    'data' => 'satuan',
                    'display_value' => 'satuan',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Satuan',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'jumlah',
                    'data' => 'jumlah',
                    'display_value' => 'jumlah',
                    'type' => 'integer',
                    'validation' => 'required|integer|min:0',
                    'label' => 'Jumlah',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'harga_per_satuan',
                    'data' => 'harga_per_satuan',
                    'display_value' => 'harga_per_satuan',
                    'type' => 'integer',
                    'validation' => 'required|integer|min:0',
                    'label' => 'Harga Per Satuan',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'berat',
                    'data' => 'berat',
                    'display_value' => 'berat',
                    'type' => 'float',
                    'validation' => 'required|numeric|min:0',
                    'label' => 'Berat',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'total_harga',
                    'data' => 'total_harga',
                    'display_value' => 'total_harga',
                    'type' => 'integer',
                    'validation' => 'required|integer|min:0',
                    'label' => 'Total Harga',
                    'required' => true,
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
                ]

            ]
        ];
    }

    public function transformed(): array
    {
        return [
            'id' => $this->id,
            'emas_asal_id' => $this->emas_asal_id,
            'emas_asal' => $this->emas_asal->name,
            'kadar_id' => $this->kadar_id,
            'kadar' => $this->kadar->name,
            'satuan' => $this->satuan,
            'jumlah' => $this->jumlah,
            'harga_per_satuan' => $this->harga_per_satuan,
            'berat' => $this->berat,
            'total_harga' => $this->total_harga,
            'keterangan' => $this->keterangan,
        ];
    }

    public function emas_asal()
    {
        return $this->belongsTo(HargaEmasEmasAsal::class, 'emas_asal_id');
    }

    public function kadar()
    {
        return $this->belongsTo(HargaEmasKadar::class, 'kadar_id');
    }

    public function pembelian()
    {
        return $this->belongsTo(Pembelian::class, 'pembelian_id');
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
