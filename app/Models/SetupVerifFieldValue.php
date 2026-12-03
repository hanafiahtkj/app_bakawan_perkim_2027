<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class SetupVerifFieldValue extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'setup_verif_field_value';

    public $timestamps = false;

    protected $fillable = ['setup_verif_field_id', 'name', 'sort_order'];

    protected $casts = [
        'setup_verif_field_id' => 'integer',
        'sort_order' => 'integer',
    ];

    public function field(): BelongsTo
    {
        return $this->belongsTo(SetupVerifField::class, 'setup_verif_field_id');
    }
}
