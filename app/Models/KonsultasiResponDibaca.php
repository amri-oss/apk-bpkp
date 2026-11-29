<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KonsultasiResponDibaca extends Model
{
    protected $table = 'konsultasi_respon_dibaca';

    protected $fillable = [
        'user_id',
        'konsultasi_id',
        'kunci',
        'dibaca_pada',
    ];

    protected $casts = [
        'dibaca_pada' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function konsultasi()
    {
        return $this->belongsTo(Konsultasi::class);
    }
}
