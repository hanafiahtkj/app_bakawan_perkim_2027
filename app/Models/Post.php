<?php

namespace App\Models;

use App\Services\Security\HtmlSanitizerService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class Post extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'posts';

    protected $fillable = ['id_user', 'title', 'content', 'status'];

    protected $appends = ['tgl', 'sanitized_content'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'Publish');
    }

    public function getTglAttribute(): ?string
    {
        return $this->created_at ? Carbon::parse($this->created_at)->isoFormat('D MMMM YYYY') : null;
    }

    public function getSanitizedContentAttribute(): string
    {
        return app(HtmlSanitizerService::class)->sanitize($this->content);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
