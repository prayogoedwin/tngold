<?php

namespace App\Models\Transaksi;

use Illuminate\Database\Eloquent\Model;
use App\Models\Transaksi\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;


// this is not real Model, just a template structure for copy paste purposes
class TransaksiKategori extends Model
{
    use SoftDeletes;
    protected $table = 'transaksi_kategoris';
    protected $fillable = [
        'name',
        'type',
        'created_by',
        'updated_by',
        'deleted_by'

    ];
    protected $casts = [];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();
            }
            //buat aktivitas
            if (auth()->check()) {
                $user = auth()->user();
                \App\Models\Aktivitas::create([
                    'user_id' => auth()->id(),
                    'tipe' => 'creating',
                    'database' => 'transaksi_kategoris',
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'keterangan' => $user->name . ' membuat kategori transaksi ' . $model->name,
                ]);
            }
        });
        static::created(function ($model) {
            //buat aktivitas
            \App\Models\Aktivitas::create([
                'user_id' => $model->created_by,
                'tipe' => 'creating',
                'database' => 'transaksi_kategoris',
                'data_id' => $model->id,
                'waktu' => now(),
                'keterangan' => $model->createdBy->name . ' membuat kategori transaksi ' . $model->name,
            ]);
        });

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
            //buat aktivitas
            if (auth()->check()) {
                $user = auth()->user();
                \App\Models\Aktivitas::create([
                    'user_id' => auth()->id(),
                    'tipe' => 'editing',
                    'database' => 'transaksi_kategoris',
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'keterangan' => $user->name . ' mengedit kategori transaksi ' . $model->name,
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
                $user = auth()->user();
                \App\Models\Aktivitas::create([
                    'user_id' => auth()->id(),
                    'tipe' => 'deleting',
                    'database' => 'transaksi_kategoris',
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'keterangan' => $user->name . ' menghapus kategori transaksi ' . $model->name,
                ]);
            }
        });
    }

    public function structure()
    {
        return [
            'parent' => null,
            'table' => 'transaksi-kategoris',
            'title' => 'Kategori Transaksi',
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
                    'label' => 'Nama Kategori',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],

                [
                    'name' => 'type',
                    'data' => 'type',
                    'display_value' => 'type',
                    'type' => 'enum',
                    'validation' => 'required|in:"IN","OUT"',
                    'label' => 'Type',
                    'options' => ['IN', 'OUT'],
                    'required' => true,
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
            'name' => $this->name,
            'type' => $this->type,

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

    public function transaksis()
    {
        return $this->hasMany(Transaksi::class);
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
