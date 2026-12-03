<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class SetupVerifField extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'setup_verif_field';

    public $timestamps = false;

    protected $fillable = ['id_setup', 'name', 'type', 'value', 'status', 'sort_order'];

    protected $casts = [
        'id_setup' => 'integer',
        'status' => 'integer',
        'sort_order' => 'integer',
    ];

    public function setup(): BelongsTo
    {
        return $this->belongsTo(SetupVerif::class, 'id_setup');
    }

    public function fieldValue(): HasMany
    {
        return $this->hasMany(SetupVerifFieldValue::class, 'setup_verif_field_id')->orderBy('sort_order');
    }
}
