<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class RtlhVerif extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'rtlh_verif';

    protected $fillable = [
        'id_rtlh',
        'id_user',
        'nik',
        'nama_lengkap',
        'alamat_lengkap',
        'jenis_pekerjaan',
        'jml_penghasilan',
        'koordinat_rumah',
        'custom_field',
        'catatan',
        'stts_verif',
    ];

    protected $casts = [
        'custom_field' => 'array',
    ];

    public function rtlh(): BelongsTo
    {
        return $this->belongsTo(Rtlh::class, 'id_rtlh');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function files(): HasMany
    {
        return $this->hasMany(RtlhVerifFiles::class, 'id_rtlh_verif');
    }
}
