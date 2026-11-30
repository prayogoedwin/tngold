<?php

namespace App\Models;

use App\Models\Pembelian\Pembelian;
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
                    'inCreateForm' => false,
                    'inEditForm' => false,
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
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    public function pembelians()
    {
        return $this->belongsToMany(Pembelian::class, 'pembelian_tokos', 'toko_id', 'pembelian_id');
    }

    public function transaksis()
    {
        return $this->belongsTo(Transaksi::class, 'toko_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'toko_users', 'toko_id', 'user_id');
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
