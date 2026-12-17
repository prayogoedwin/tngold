<?php

namespace App\Models\Aktivitas;

use App\Models\Aktivitas\AktivitasTable;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;


class Aktivitas extends Model
{
    protected $table = 'aktivitas';
    protected $fillable = [
        'user_id',
        'toko_id',
        'tipe',
        'aktivitas_table_id',
        'data_id',
        'waktu',
        'judul',
        'keterangan',

    ];
    
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function structure()
    {
        return [
            'parent' => null,
            'table' => 'aktivitas',
            'title' => 'Aktivitas',
            'table_has_actions' => false,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'user_id',
                    'data' => 'user.name',
                    'display_value' => 'user.name',
                    'type' => 'select',
                    'validation' => 'required|exists:users,id',
                    'label' => 'User',
                    'options' => User::all()->pluck('name', 'id')->toArray(),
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
                    'options' => \App\Models\Toko::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'tipe',
                    'data' => 'tipe',
                    'display_value' => 'tipe',
                    'type' => 'enum',
                    'validation' => 'required|in:login,creating,editing,deleting',
                    'label' => 'Tipe',
                    'options' => ['login', 'creating', 'editing', 'deleting'],
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'aktivitas_table_id',
                    'data' => 'aktivitas_table.name',
                    'display_value' => 'aktivitasTable.name',
                    'type' => 'select',
                    'validation' => 'required|integer|exists:aktivitas_tables,id',
                    'label' => 'Aktivitas Table ID',
                    'options' => AktivitasTable::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'data_id',
                    'data' => 'data_id',
                    'display_value' => 'data_id',
                    'type' => 'integer',
                    'validation' => 'required|integer',
                    'label' => 'Data ID',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'waktu',
                    'data' => 'waktu',
                    'display_value' => 'waktu',
                    'type' => 'timestamp',
                    'validation' => 'required|date',
                    'label' => 'Waktu',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'judul',
                    'data' => 'judul',
                    'display_value' => 'judul',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Judul',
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
                    'validation' => 'required|string|max:255',
                    'label' => 'Keterangan',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],


            ]
        ];
    }

    //untuk keluaran api
    public function transformed()
    {

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'toko_id' => $this->toko_id,
            'toko' => $this->toko? $this->toko->transformed() : null,
            'tipe' => $this->tipe,
            'aktivitas_table_id' => $this->aktivitas_table_id,
            'aktivitas_table' => $this->aktivitasTable? $this->aktivitasTable->name : null,
            'data_id' => $this->data_id,
            'waktu' => $this->waktu,
            'judul' => $this->judul,
            'keterangan' => $this->keterangan,
            'user' => $this->user->transformed(),
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function toko()
    {
        return $this->belongsTo(Toko::class, 'toko_id');
    }

    public function aktivitasTable()
    {
        return $this->belongsTo(AktivitasTable::class, 'aktivitas_table_id');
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
