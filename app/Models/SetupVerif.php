<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class SetupVerif extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'setup_verif';

    protected $fillable = ['parent_id', 'name', 'status'];

    public function fields(): HasMany
    {
        return $this->hasMany(SetupVerifField::class, 'id_setup')->orderBy('sort_order');
    }
}
