<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use OwenIt\Auditing\Contracts\Auditable;

class Rtlh extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'rtlh';

    protected $fillable = [
        'id_user',
        'nik',
        'no_kk',
        'nama_lengkap',
        'id_kecamatan',
        'id_kelurahan',
        'alamat_lengkap',
        'tgl_lahir',
        'jenis_kelamin',
        'jenis_pekerjaan',
        'jml_penghasilan',
        'pernah_dibantu',
        'bantuan_dari',
        'umur',
        'pendidikan',
        'kawasan_rumah',
        'stts_verif',
        'stts_realisasi',
        'is_old',
    ];

    protected $casts = [
        'id_user' => 'integer',
        'id_kecamatan' => 'integer',
        'id_kelurahan' => 'integer',
        'tgl_lahir' => 'date',
        'jenis_kelamin' => 'integer',
        'jenis_pekerjaan' => 'integer',
        'jml_penghasilan' => 'integer',
        'pernah_dibantu' => 'integer',
        'umur' => 'integer',
        'pendidikan' => 'integer',
        'kawasan_rumah' => 'integer',
        'stts_verif' => 'integer',
        'stts_realisasi' => 'integer',
        'is_old' => 'integer',
    ];

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['Admin', 'superuser', 'TFL'])) {
            return $query;
        }

        if ($user->hasAnyRole(['General', 'Konsultan'])) {
            return $query->where('rtlh.id_user', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_kecamatan', 'id');
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'id_kelurahan', 'id');
    }

    public function kondisiRumah(): HasOne
    {
        return $this->hasOne(RtlhKondisiRumah::class, 'id_rtlh');
    }

    public function kelayakanRumah(): HasOne
    {
        return $this->hasOne(RtlhKelayakanRumah::class, 'id_rtlh');
    }

    public function bukti(): HasMany
    {
        return $this->hasMany(RtlhBukti::class, 'id_rtlh');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(RtlhVerif::class, 'id_rtlh');
    }

    public function latestVerification(): HasOne
    {
        return $this->hasOne(RtlhVerif::class, 'id_rtlh')->latestOfMany('id');
    }

    public function catatan(): HasMany
    {
        return $this->hasMany(RtlhCatatan::class, 'id_rtlh');
    }

    public function latestCatatan(): HasOne
    {
        return $this->hasOne(RtlhCatatan::class, 'id_rtlh')->latestOfMany('id');
    }

    public function statusVerif(): BelongsTo
    {
        return $this->belongsTo(SttsVerif::class, 'stts_verif');
    }

    public function statusRealisasi(): BelongsTo
    {
        return $this->belongsTo(SttsRealisasi::class, 'stts_realisasi');
    }
}
