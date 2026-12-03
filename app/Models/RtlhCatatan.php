<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class RtlhCatatan extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'rtlh_catatan';

    protected $fillable = ['id_user', 'id_rtlh', 'catatan'];

    public function rtlh(): BelongsTo
    {
        return $this->belongsTo(Rtlh::class, 'id_rtlh');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
