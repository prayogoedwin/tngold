<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Aktivitas extends Model
{
    use SoftDeletes;
    protected $table = 'aktivitas';
    protected $fillable = [
        'user_id',
        'tipe',
        'database',
        'data_id',
        'waktu',
        'keterangan',
        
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
                    'name' => 'database',
                    'data' => 'database',
                    'display_value' => 'database',
                    'type' => 'string',
                    'validation' => 'required|string',
                    'label' => 'Database',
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
            'tipe' => $this->tipe,
            'database' => $this->database,
            'data_id' => $this->data_id,
            'waktu' => $this->waktu,
            'keterangan' => $this->keterangan,
            'user' => $this->user->transformed(),
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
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
