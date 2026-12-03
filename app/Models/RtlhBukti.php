<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class RtlhBukti extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'rtlh_bukti';

    public $timestamps = false;

    protected $fillable = ['id_rtlh', 'id_setup_bukti'];

    public function rtlh(): BelongsTo
    {
        return $this->belongsTo(Rtlh::class, 'id_rtlh');
    }

    public function setup(): BelongsTo
    {
        return $this->belongsTo(SetupRtlh::class, 'id_setup_bukti');
    }
}
