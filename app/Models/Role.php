<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            //generate slug = slug dari name              
            $model->slug = \Illuminate\Support\Str::slug($model->name);
            
        });

        static::updating(function ($model) {
            //update slug = slug dari name              
            $model->slug = \Illuminate\Support\Str::slug($model->name);
        });
    }

    public function transformed(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
