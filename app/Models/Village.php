<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class Village extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'indonesia_villages';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'district_id', 'name', 'meta'];

    protected $casts = [
        'meta' => 'array',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id', 'id');
    }
}
