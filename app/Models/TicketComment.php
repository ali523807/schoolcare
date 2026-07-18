<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketComment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['ticket_id', 'user_id', 'body', 'is_internal', 'visibility'];

    protected static function booted(): void
    {
        static::creating(function (TicketComment $comment): void {
            if (! $comment->isDirty('visibility')) {
                $comment->visibility = $comment->is_internal ? 'internal' : 'public';
            }
        });
    }

    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
