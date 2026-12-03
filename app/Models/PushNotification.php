<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushNotification extends Model
{
    use HasFactory;

    protected $table = 'push_notifications';

    protected $fillable = ['id_user', 'title', 'body', 'img'];

    protected $appends = ['tgl_notif'];

    public function getTglNotifAttribute(): ?string
    {
        return $this->created_at ? Carbon::parse($this->created_at)->diffForHumans() : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
