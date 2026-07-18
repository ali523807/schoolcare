<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketParticipant extends Model
{
    use BelongsToTenant;

    protected $fillable = ['ticket_id', 'user_id', 'role', 'added_by_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
