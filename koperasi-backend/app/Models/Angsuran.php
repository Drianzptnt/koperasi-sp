<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Angsuran extends Model
{
    protected $table = 'angsuran';

    protected $fillable = [
        'pinjaman_id',
        'angsuran_ke',
        'jumlah_bayar',
        'tanggal_bayar',
        'tanggal_jatuh_tempo',
        'sisa_hutang',
        'keterangan',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_bayar' => 'date',
        'tanggal_jatuh_tempo' => 'date',
        'verified_at' => 'datetime',
    ];

    public function pinjaman()
    {
        return $this->belongsTo(Pinjaman::class, 'pinjaman_id');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
