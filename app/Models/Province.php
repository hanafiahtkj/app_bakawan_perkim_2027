<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Province extends Model
{
    protected $table = 'indonesia_provinces';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'name', 'meta'];

    protected $casts = [
        'meta' => 'array',
    ];

    public function cities(): HasMany
    {
        return $this->hasMany(City::class, 'province_id', 'id');
    }
}
