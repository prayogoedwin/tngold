<?php

namespace App\Models\Aktivitas;

use Illuminate\Database\Eloquent\Model;

class AktivitasTable extends Model
{
    protected $table = 'aktivitas_tables';
    protected $fillable = [
        'name',
        

    ];
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function transformed()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
