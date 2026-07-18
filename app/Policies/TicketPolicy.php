<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        if ($ticket->implicated_user_id === $user->id) {
            return false;
        }

        if ($ticket->is_safeguarding) {
            return $ticket->requester_id === $user->id
                || $ticket->assignee_id === $user->id
                || $ticket->participants()->where('user_id', $user->id)->exists();
        }

        return $this->managesAllTickets($user)
            || $ticket->requester_id === $user->id
            || $ticket->assignee_id === $user->id;
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->viewInternalNotes($user, $ticket) && $this->managesAllTickets($user);
    }

    public function transition(User $user, Ticket $ticket): bool
    {
        return $this->managesAllTickets($user) || $ticket->assignee_id === $user->id;
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function viewInternalNotes(User $user, Ticket $ticket): bool
    {
        if ($ticket->is_safeguarding) {
            return $ticket->implicated_user_id !== $user->id
                && ($ticket->assignee_id === $user->id || $ticket->participants()->where('user_id', $user->id)->exists());
        }

        return $this->managesAllTickets($user) || $ticket->assignee_id === $user->id;
    }

    public function viewRestrictedNotes(User $user, Ticket $ticket): bool
    {
        return $ticket->is_safeguarding
            && $ticket->implicated_user_id !== $user->id
            && $ticket->participants()->where('user_id', $user->id)->exists();
    }

    public function manageParticipants(User $user, Ticket $ticket): bool
    {
        return $ticket->is_safeguarding && $this->viewRestrictedNotes($user, $ticket) && in_array($user->role, ['principal', 'admin'], true);
    }

    public function createInternalNotes(User $user, Ticket $ticket): bool
    {
        return $this->viewInternalNotes($user, $ticket)
            && in_array($user->role, ['principal', 'admin', 'teacher', 'staff'], true);
    }

    private function managesAllTickets(User $user): bool
    {
        return in_array($user->role, ['principal', 'admin'], true);
    }
}
