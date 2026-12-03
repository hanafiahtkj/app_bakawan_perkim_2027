<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class BantaranSungai extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'bantaran_sungai';

    protected $fillable = [
        'id_kecamatan',
        'id_kelurahan',
        'jenis',
        'jenis_penanganan',
    ];

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_kecamatan', 'id');
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'id_kelurahan', 'id');
    }
}
