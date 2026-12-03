<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class RtlhVerifFiles extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'rtlh_verif_files';

    protected $appends = ['file_url', 'is_pdf'];

    protected $fillable = ['id_rtlh', 'id_rtlh_verif', 'type', 'id_setup', 'files'];

    protected $casts = [
        'id_rtlh' => 'integer',
        'id_rtlh_verif' => 'integer',
        'id_setup' => 'integer',
    ];

    public function getFileUrlAttribute(): ?string
    {
        if (! $this->files || trim($this->files) === '') {
            return null;
        }

        if ($this->id_rtlh && $this->id) {
            return route('rtlh.media.verif', [
                'rtlh' => $this->id_rtlh,
                'file' => $this->id,
            ]);
        }

        return null;
    }

    public function getIsPdfAttribute(): bool
    {
        return str_ends_with(strtolower((string) $this->files), '.pdf');
    }

    public function rtlh(): BelongsTo
    {
        return $this->belongsTo(Rtlh::class, 'id_rtlh');
    }

    public function verification(): BelongsTo
    {
        return $this->belongsTo(RtlhVerif::class, 'id_rtlh_verif');
    }

    public function setup(): BelongsTo
    {
        return $this->belongsTo(SetupVerifField::class, 'id_setup');
    }
}
