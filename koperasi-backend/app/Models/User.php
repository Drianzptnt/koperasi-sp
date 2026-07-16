<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'username',
        'email',
        'password',
        'no_hp',
        'role',
        'status',
        'alamat',
        'avatar',
        'banner',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Relationships
    public function simpanan()
    {
        return $this->hasMany(Simpanan::class, 'user_id');
    }

    public function pinjaman()
    {
        return $this->hasMany(Pinjaman::class, 'user_id');
    }

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'user_id');
    }

    // Helper methods
    public function isSupervisor()
    {
        return $this->role === 'supervisor';
    }

    public function isPenanggungJawab()
    {
        return $this->role === 'penanggung_jawab';
    }

    public function isAnggota()
    {
        return $this->role === 'anggota';
    }
}
