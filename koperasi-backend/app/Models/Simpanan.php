<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Simpanan extends Model
{
    protected $table = 'simpanan';

    protected $fillable = [
        'user_id',
        'jenis_simpanan', // 'pokok' atau 'wajib'
        'jumlah',
        'tanggal_simpan',
        'bukti_transaksi',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_simpan' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
