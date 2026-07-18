<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TicketAttachment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'ticket_id',
        'uploaded_by_id',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'scan_status',
        'scanned_at',
        'scan_message',
    ];

    protected static function booted(): void
    {
        static::creating(function (TicketAttachment $attachment): void {
            $attachment->public_id ??= (string) Str::ulid();
        });
    }

    protected function casts(): array
    {
        return ['size' => 'integer', 'scanned_at' => 'datetime'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }
}
