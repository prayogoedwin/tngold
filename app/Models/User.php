<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'theme_preference',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted()
    {
        
        static::created(function ($model) {
            //buat aktivitas
            \App\Models\Aktivitas\Aktivitas::create([
                'user_id' => auth()->id(),
                'tipe' => 'creating',
                'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Master')->first()->id,
                'data_id' => $model->id,
                'waktu' => now(),
                'judul' => auth()->user()->name . ' membuat User transaksi ' . $model->name,
            ]);
        });

        static::updating(function ($model) {
            
            //buat aktivitas
            if (auth()->check()) {
                $user = auth()->user();
                \App\Models\Aktivitas\Aktivitas::create([
                    'user_id' => auth()->id(),
                    'tipe' => 'editing',
                    'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Master')->first()->id,
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'judul' => $user->name . ' mengedit User transaksi ' . $model->name,
                ]);
            }
        });

        static::deleting(function ($model) {
            
            //buat aktivitas
            if (auth()->check()) {
                $user = auth()->user();
                \App\Models\Aktivitas\Aktivitas::create([
                    'user_id' => auth()->id(),
                    'tipe' => 'deleting',
                    'aktivitas_table_id' => \App\Models\Aktivitas\AktivitasTable::where('name', 'Master')->first()->id,
                    'data_id' => $model->id,
                    'waktu' => now(),
                    'judul' => $user->name . ' menghapus User transaksi ' . $model->name,
                ]);
            }
        });
    }

    public function transformed(): array
    {
        //contoh filter label = Rina · Toko A
        if ($this->tokos->isNotEmpty()) {
            $filter_label = $this->name . ' · ' . $this->tokos->pluck('name')->join(' · ');
        } else {
            $filter_label = $this->name;
        }
        return [
            'id' => $this->id,
            'name' => $this->name,
            'initials' => $this->initials(),
            'filter_label' => $filter_label,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'theme_preference' => $this->theme_preference,
            'roles' => $this->roles->map(fn($role) => $role->transformed()),
            
        ];
    }

    public function transformedTanpaRoles(): array
    {
        //contoh filter label = Rina · Toko A
        if ($this->tokos->isNotEmpty()) {
            $filter_label = $this->name . ' · ' . $this->tokos->pluck('name')->join(' · ');
        } else {
            $filter_label = $this->name;
        }


        return [
            'id' => $this->id,
            'name' => $this->name,
            'initials' => $this->initials(),
            'filter_label' => $filter_label,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'theme_preference' => $this->theme_preference,
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn(string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function rolesOne()
    {
        return $this->belongsToMany(Role::class)->first();
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(FcmToken::class);
    }

    public function fcmToken()
    {
        return $this->hasOne(FcmToken::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()->where('name', $role)->exists();
    }

    public function hasRoles(array $roles): bool
    {
        return $this->roles()->whereIn('name', $roles)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->roles()->whereHas('permissions', function ($query) use ($permission) {
            $query->where('name', $permission);
        })->exists();
    }

    public function assignRole(string|Role $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->syncWithoutDetaching([$role->id]);
    }

    public function removeRole(string|Role $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->detach($role->id);
    }

    public function tokos(): BelongsToMany
    {
        return $this->belongsToMany(Toko::class, 'toko_users', 'user_id', 'toko_id');
    }

    public function tokosOne()
    {
        return $this->belongsToMany(Toko::class, 'toko_users', 'user_id', 'toko_id')->first();
    }

    public function isRestrictedToAToko(): bool
    {
        //jika role admin-toko dan hanya punya satu toko, maka dianggap terbatas pada satu toko
        return $this->hasRole('admin-toko') && $this->tokos()->count() === 1;
    }

    /**
     * ID toko jika user dibatasi ke satu toko (admin-toko), selain itu null (mis. super admin).
     */
    public function restrictedTokoId(): ?int
    {
        if (! $this->isRestrictedToAToko()) {
            return null;
        }

        return (int) $this->tokos()->value('tokos.id');
    }
}
