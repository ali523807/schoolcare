<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SafeguardingController extends Controller
{
    public function update(Request $request, TenantContext $context, string $school, string $ticketPublicId): RedirectResponse
    {
        $ticket = $this->ticket($context, $ticketPublicId);
        Gate::authorize('manageParticipants', $ticket);
        $validated = $request->validate([
            'safeguarding_severity' => ['required', Rule::in(['unassessed', 'low', 'medium', 'high', 'immediate_danger'])],
        ]);
        $ticket->update($validated);
        $this->audit($request, $ticket, 'safeguarding.severity_changed', $validated);

        return back()->with('success', 'Safeguarding severity updated.');
    }

    public function addParticipant(Request $request, TenantContext $context, string $school, string $ticketPublicId): RedirectResponse
    {
        $ticket = $this->ticket($context, $ticketPublicId);
        Gate::authorize('manageParticipants', $ticket);
        $validated = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $context->id())->whereIn('role', ['principal', 'admin', 'teacher', 'staff'])->where('status', 'active'))],
            'role' => ['required', Rule::in(['lead', 'reviewer', 'observer'])],
        ]);
        abort_if((int) $validated['user_id'] === $ticket->implicated_user_id, 422, 'The implicated person cannot be added to the safeguarding team.');
        $ticket->participants()->updateOrCreate(['user_id' => $validated['user_id']], ['role' => $validated['role'], 'added_by_id' => $request->user()->id]);
        $this->audit($request, $ticket, 'safeguarding.participant_added', $validated);

        return back()->with('success', 'Safeguarding participant added.');
    }

    public function removeParticipant(Request $request, TenantContext $context, string $school, string $ticketPublicId, int $participant): RedirectResponse
    {
        $ticket = $this->ticket($context, $ticketPublicId);
        Gate::authorize('manageParticipants', $ticket);
        $record = $ticket->participants()->whereKey($participant)->firstOrFail();
        abort_if($record->user_id === $request->user()->id, 422, 'You cannot remove yourself from the safeguarding team.');
        $record->delete();
        $this->audit($request, $ticket, 'safeguarding.participant_removed', ['user_id' => $record->user_id]);

        return back()->with('success', 'Safeguarding participant removed.');
    }

    private function ticket(TenantContext $context, string $publicId): Ticket
    {
        return Ticket::withoutGlobalScopes()->where('tenant_id', $context->id())->where('public_id', $publicId)->firstOrFail();
    }

    private function audit(Request $request, Ticket $ticket, string $action, array $metadata): void
    {
        ActivityLog::create(['actor_id' => $request->user()->id, 'action' => $action, 'subject_type' => Ticket::class, 'subject_id' => $ticket->id, 'metadata' => $metadata, 'ip_address' => $request->ip()]);
    }
}
