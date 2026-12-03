<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class RtlhKondisiRumah extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'rtlh_kondisi_rumah';

    public $timestamps = false;

    protected $appends = ['foto_bangunan_url'];

    protected $fillable = [
        'id_rtlh',
        'jml_kk',
        'jml_penghuni',
        'panjang',
        'lebar',
        'stts_tanah',
        'stts_rumah',
        'stts_tanah_lain',
        'stts_rumah_lain',
        'bukti_kepemilikan',
        'foto_bangunan',
        'koordinat_rumah',
    ];

    public function getFotoBangunanUrlAttribute(): ?string
    {
        if (! $this->foto_bangunan || trim($this->foto_bangunan) === '') {
            return null;
        }

        if (str_starts_with($this->foto_bangunan, 'http://') || str_starts_with($this->foto_bangunan, 'https://')) {
            return $this->foto_bangunan;
        }

        if ($this->id_rtlh) {
            return route('rtlh.media.foto', $this->id_rtlh);
        }

        return null;
    }

    public function rtlh(): BelongsTo
    {
        return $this->belongsTo(Rtlh::class, 'id_rtlh');
    }
}
