<?php

namespace App\Models;

use App\Models\Pembelian\Pembelian;
use App\Models\Transaksi\Transaksi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Toko extends Model
{
    use SoftDeletes;
    protected $table = 'tokos';
    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
        'created_by',
        'updated_by',
        'deleted_by',
    ];
    protected $casts = [
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'deleted_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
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
            'parent' => null,
            'table' => 'tokos',
            'title' => 'Toko',
            'table_has_actions' => true,
            'table_has_timestamps' => false,
            'index_has_download' => false,

            'columns' => [
                [
                    'name' => 'name',
                    'data' => 'name',
                    'display_value' => 'name',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Name',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'code',
                    'data' => 'code',
                    'display_value' => 'code',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Code',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'address',
                    'data' => 'address',
                    'display_value' => 'address',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Address',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'phone',
                    'data' => 'phone',
                    'display_value' => 'phone',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Phone',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'users',
                    'data' => 'users',
                    'display_value' => 'admins',
                    'type' => 'has-many',
                    'validation' => 'nullable|array|max:255',
                    'label' => 'Admins',
                    //user yang rolenya admin-toko, dan yang belum punya toko (atau sudah jadi admin toko ini)
                    'options' => User::whereHas('roles', function($query) {
                        $query->where('name', 'admin-toko');
                    })->where(function ($query) {
                        $query->whereDoesntHave('tokos');
                        if ($this->exists) {
                            $query->orWhereHas('tokos', fn($q) => $q->where('tokos.id', $this->id));
                        }
                    })->pluck('name', 'id')->toArray(),
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],

            ]
        ];
    }

    public function transformed(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'address' => $this->address,
            'phone' => $this->phone,
            'current_saldo' => $this->currentSaldo(),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    public function pembelians()
    {
        return $this->belongsToMany(Pembelian::class, 'pembelian_tokos', 'toko_id', 'pembelian_id');
    }

    public function transaksis()
    {
        return $this->hasMany(Transaksi::class, 'toko_id');
    }

    public function currentSaldo()
    {
        $saldoMasuk = $this->transaksis()->where('transaksi_tipe_id', 1)->sum('nominal');
        $saldoKeluar = $this->transaksis()->where('transaksi_tipe_id', 2)->sum('nominal');
        return $saldoMasuk - $saldoKeluar;
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'toko_users', 'toko_id', 'user_id');
    }

    public function getInitialAttribute(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()
            ->map(fn($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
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
