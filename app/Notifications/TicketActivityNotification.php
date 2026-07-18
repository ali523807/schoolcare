<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Ticket $ticket,
        private readonly string $event,
        private readonly string $message,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $school = $this->ticket->tenant;

        return (new MailMessage)
            ->subject("SchoolCare ticket update: {$this->ticket->ticket_number}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->ticket->is_confidential ? 'A confidential ticket has an update.' : $this->message)
            ->line("Ticket reference: {$this->ticket->ticket_number}")
            ->action('View ticket', route('school.tickets.show', [$school->slug, $this->ticket->public_id]))
            ->line('Sign in to SchoolCare to view details. Sensitive content is not included in this email.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tenant_id' => $this->ticket->tenant_id,
            'ticket_public_id' => $this->ticket->public_id,
            'ticket_number' => $this->ticket->ticket_number,
            'event' => $this->event,
            'message' => $this->ticket->is_confidential ? 'A confidential ticket has an update.' : $this->message,
            'school_slug' => $this->ticket->tenant->slug,
        ];
    }
}
