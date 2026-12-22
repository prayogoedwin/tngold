<?php

namespace App\Models\HargaEmas;

use App\Models\HargaEmas\HargaEmasHistory;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class HargaEmas extends Model
{
    use SoftDeletes;
    protected $table = 'harga_emas';
    protected $fillable = [
        'toko_id',
        'emas_asal_id',
        'name',
        'sumber',
        'kadar_id',
        'satuan',
        'jumlah',
        'harga_beli', ////harga beli per jumlah/satuan
        'keterangan',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public const SATUAN_DEFAULT = 'gram';

    protected $casts = [
        'toko_id' => 'integer',
        'kadar_id' => 'integer',
        'jumlah' => 'integer',
        'harga_beli' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'deleted_by' => 'integer',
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
            //auto generate name based on emas_asal_id, kadar, and satuan
            if(!$model->name) {
                $model->name = \App\Models\HargaEmas\HargaEmasEmasAsal::find($model->emas_asal_id)->name
                    . ' ' . $model->kadar->name;
            }
            

            
        });

        static::created(function ($model) {
            $model->recordHargaHistory();

            //buat aktivitas
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => $model->created_by,
                'tipe' => 'creating',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Master')->first()->id,
                'data_id' => $model->id,
                'waktu' => now(),
                //Rina membuat pembelian $model->name
                'judul' => $model->createdBy->name . ' membuat harga emas ' . $model->name,
            ]);
        });

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
            //buat aktivitas
            $user = auth()->user();
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => $model->updated_by,
                'tipe' => 'editing',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Master')->first()->id,
                'data_id' => $model->id,
                'waktu' => now(),
                'judul' => $user->name . ' mengedit harga emas ' . $model->name,
            ]);
        });
        static::updated(function ($model) {
            // History hanya dibuat jika harga_beli berubah
            if ($model->wasChanged('harga_beli')) {
                $model->recordHargaHistory();
            }
        });


        static::deleting(function ($model) {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
            //buat aktivitas
            $user = auth()->user();
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => $model->deleted_by,
                'tipe' => 'deleting',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Master')->first()->id,
                'data_id' => $model->id,
                'waktu' => now(),
                'judul' => $user->name . ' menghapus harga emas ' . $model->name,
            ]);
        });
    }

    public function structure()
    {
        return [
            'parent' => null,
            'table' => 'harga-emas',
            'title' => 'Harga Emas',
            'table_has_actions' => true,
            'table_has_timestamps' => true,
            'index_has_download' => false,
            'index_has_filter' => true,

            'columns' => [
                [
                    'name' => 'name',
                    'data' => 'name',
                    'display_value' => 'name',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Nama Produk',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'toko_id',
                    'data' => 'toko.name',
                    'display_value' => 'toko.name',
                    'type' => 'select',
                    'has_filter' => true,
                    'validation' => 'required|exists:tokos,id',
                    'label' => 'Toko',
                    // admin-toko hanya melihat tokonya sendiri
                    'options' => Toko::query()
                        ->when(auth()->user()?->restrictedTokoId(), fn($q, $tokoId) => $q->where('id', $tokoId))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'emas_asal_id',
                    'data' => 'emas_asal.name',
                    'display_value' => 'emasAsal.name',
                    'type' => 'select',
                    'has_filter' => true,
                    'validation' => 'required|exists:harga_emas_emas_asal,id',
                    'label' => 'Emas Asal',
                    'options' => \App\Models\HargaEmas\HargaEmasEmasAsal::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'sumber',
                    'data' => 'sumber',
                    'display_value' => 'sumber',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Sumber',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false, // disembunyikan, pakai default DB ('Official')
                    'inEditForm' => false,
                    'inShowPage' => false,
                ],

                [
                    'name' => 'kadar_id',
                    'data' => 'kadar.name',
                    'display_value' => 'kadar.name',
                    'type' => 'select',
                    'validation' => 'required|exists:harga_emas_kadars,id',
                    'label' => 'Kadar',
                    'required' => true,
                    'inTable' => true,
                    'options' => \App\Models\HargaEmas\HargaEmasKadar::all()->pluck('name', 'id')->toArray(),
                    'inCreateForm' => false, // otomatis pakai kadar pertama (lihat HargaEmasController@store)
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
                    'default' => self::SATUAN_DEFAULT,
                    'readonly' => true, // selalu gram, tidak bisa diubah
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
                    'default' => 1,
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'harga_beli',
                    'data' => 'harga_beli',
                    'display_value' => 'harga_beli',
                    'type' => 'money',
                    'validation' => 'required|integer|min:0',
                    'label' => 'Harga Beli (per Gram)',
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
                ],

            ]
        ];
    }

    //untuk response api
    public function transformed()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'toko_id' => $this->toko_id,
            'toko' => $this->toko?->name,
            'emas_asal_id' => $this->emas_asal_id,
            'kadar_id' => $this->kadar_id,
            'emas_asal' => $this->emasAsal()->first()->name,
            'sumber' => $this->sumber,
            'kadar' => $this->kadar()->first()->name,
            'satuan' => $this->satuan,
            'jumlah' => $this->jumlah,
            'harga_beli' => $this->harga_beli,
            'keterangan' => $this->keterangan,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'created_by' => $this->createdBy?->name,
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
            'updated_by' => $this->updatedBy?->name,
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


    public function toko()
    {
        return $this->belongsTo(Toko::class, 'toko_id');
    }

    /**
     * Filter harga emas milik toko tertentu (null = tanpa filter).
     */
    public function scopeForToko($query, ?int $tokoId)
    {
        return $query->when($tokoId, fn($q) => $q->where('toko_id', $tokoId));
    }

    /**
     * admin-toko hanya boleh mengakses harga emas tokonya sendiri.
     */
    public function bisaDiaksesOleh(?User $user): bool
    {
        $tokoId = $user?->restrictedTokoId();

        return $tokoId === null || $this->toko_id === $tokoId;
    }

    /**
     * Satu toko hanya boleh punya satu harga untuk kombinasi emas asal + kadar yang sama.
     *
     * @throws ValidationException
     */
    public static function assertUnik(array $data, ?int $ignoreId = null): void
    {
        $exists = static::query()
            ->where('toko_id', $data['toko_id'] ?? null)
            ->where('emas_asal_id', $data['emas_asal_id'] ?? null)
            ->where('kadar_id', $data['kadar_id'] ?? null)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'emas_asal_id' => 'Harga emas untuk toko, emas asal & kadar ini sudah ada.',
            ]);
        }
    }

    public function emasAsal()
    {
        return $this->belongsTo(HargaEmasEmasAsal::class, 'emas_asal_id');
    }

    public function kadar()
    {
        return $this->belongsTo(HargaEmasKadar::class, 'kadar_id');
    }

    public function hargaEmasHistories()
    {
        return $this->hasMany(HargaEmasHistory::class, 'harga_emas_id');
    }


    public function recordHargaHistory()
    {
        $this->hargaEmasHistories()->create([
            'tanggal' => now(),
            'harga_beli' => $this->harga_beli,
        ]);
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
