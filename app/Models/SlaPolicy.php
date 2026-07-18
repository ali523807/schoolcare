<?php

namespace App\Models;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaPolicy extends Model
{
    use BelongsToTenant;

    protected $fillable = ['category_id', 'priority', 'resolution_minutes', 'is_active'];

    protected function casts(): array
    {
        return ['priority' => TicketPriority::class, 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
