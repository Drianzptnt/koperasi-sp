<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    use HasFactory;

    protected $table = 'anggota';
    protected $primaryKey = 'id_anggota';

    protected $fillable = [
        'id_user',
        'alamat',
        'tanggal_daftar',
    ];

    protected $casts = [
        'tanggal_daftar' => 'date',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function simpanans()
    {
        return $this->hasMany(Simpanan::class, 'id_anggota', 'id_anggota');
    }

    public function pinjamans()
    {
        return $this->hasMany(Pinjaman::class, 'id_anggota', 'id_anggota');
    }

    // Helper methods
    public function getTotalSimpanan()
    {
        return $this->simpanans()->sum('jumlah');
    }

    public function getTotalPinjaman()
    {
        return $this->pinjamans()
            ->whereIn('status', ['berjalan', 'lunas'])
            ->sum('jumlah_pinjaman');
    }
}
