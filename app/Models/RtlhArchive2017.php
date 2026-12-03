<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RtlhArchive2017 extends Model
{
    protected $table = '__rtlh';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'tgl_lahir' => 'date',
    ];

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_kecamatan2', 'id');
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'id_kelurahan2', 'id');
    }
}
