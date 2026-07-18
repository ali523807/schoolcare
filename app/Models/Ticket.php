<?php

namespace App\Models;

use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ticket extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'ticket_number',
        'type',
        'category_id',
        'requester_id',
        'student_id',
        'assignee_id',
        'implicated_user_id',
        'subject',
        'description',
        'priority',
        'status',
        'is_confidential',
        'is_safeguarding',
        'safeguarding_severity',
        'due_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            $ticket->public_id ??= (string) Str::ulid();
            $ticket->ticket_number ??= sprintf('SC-%s-%s', now()->format('Y'), strtoupper(Str::random(6)));
        });
    }

    protected function casts(): array
    {
        return [
            'type' => TicketType::class,
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'is_confidential' => 'boolean',
            'is_safeguarding' => 'boolean',
            'due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function implicatedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'implicated_user_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(TicketParticipant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (in_array($user->role, ['principal', 'admin'], true)) {
            return $query->where(function (Builder $builder) use ($user): void {
                $builder->where('is_safeguarding', false)
                    ->orWhere(function (Builder $restricted) use ($user): void {
                        $restricted->where('is_safeguarding', true)
                            ->where(fn (Builder $access) => $access->where('requester_id', $user->id)->orWhere('assignee_id', $user->id)->orWhereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id)))
                            ->where(fn (Builder $safe) => $safe->whereNull('implicated_user_id')->orWhere('implicated_user_id', '!=', $user->id));
                    });
            });
        }

        return $query->where(function (Builder $builder) use ($user): void {
            $builder->where('requester_id', $user->id)
                ->orWhere('assignee_id', $user->id)
                ->orWhereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id));
        })->where(fn (Builder $safe) => $safe->whereNull('implicated_user_id')->orWhere('implicated_user_id', '!=', $user->id));
    }
}
