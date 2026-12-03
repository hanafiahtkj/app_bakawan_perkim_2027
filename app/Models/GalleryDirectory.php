<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class GalleryDirectory extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'gallery_directory';

    protected $fillable = ['name', 'path'];

    public function files(): HasMany
    {
        return $this->hasMany(GalleryFile::class, 'id_directory', 'id');
    }
}
