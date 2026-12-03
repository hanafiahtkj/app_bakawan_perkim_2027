<?php

namespace App\Models;

use App\Services\Media\SecureUploadService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class GalleryFile extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'gallery_files';

    protected $appends = ['file_url'];

    protected $fillable = ['id_directory', 'path', 'file_name'];

    public function getFileUrlAttribute(): ?string
    {
        return app(SecureUploadService::class)->resolveUrl($this->path);
    }

    public function directory(): BelongsTo
    {
        return $this->belongsTo(GalleryDirectory::class, 'id_directory', 'id');
    }
}
