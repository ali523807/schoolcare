<?php

namespace App\Policies;

use App\Models\TicketAttachment;
use App\Models\User;

class TicketAttachmentPolicy
{
    public function view(User $user, TicketAttachment $attachment): bool
    {
        return $user->can('view', $attachment->ticket);
    }

    public function delete(User $user, TicketAttachment $attachment): bool
    {
        return $this->view($user, $attachment)
            && (in_array($user->role, ['principal', 'admin'], true)
                || $attachment->uploaded_by_id === $user->id);
    }
}
