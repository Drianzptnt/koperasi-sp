<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    protected $table = 'laporan';

    protected $fillable = [
        'user_id',
        'created_by',
        'periode',
        'judul',
        'isi_laporan',
        'jenis_laporan', // 'bulanan', 'tahunan', 'khusus'
        'file_pdf',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'periode' => 'date',
        'published_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publishedBy()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
