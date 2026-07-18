<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TicketEscalation extends Model
{
    use BelongsToTenant;

    protected $fillable = ['ticket_id', 'type', 'triggered_at'];

    protected function casts(): array
    {
        return ['triggered_at' => 'datetime'];
    }
}
