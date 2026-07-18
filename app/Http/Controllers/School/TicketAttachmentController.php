<?php

namespace App\Http\Controllers\School;

use App\Domain\Tickets\Services\TicketNotifier;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Security\AttachmentScanner;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TicketAttachmentController extends Controller
{
    public function store(Request $request, TenantContext $context, string $school, string $ticketPublicId): RedirectResponse
    {
        $ticket = $this->ticket($ticketPublicId, $context);
        Gate::authorize('comment', $ticket);
        $validated = $request->validate([
            'attachment' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt,csv',
            ],
        ]);
        $file = $validated['attachment'];
        $disk = 'local';
        $path = $file->storeAs(
            sprintf('tenants/%d/tickets/%s', $context->id(), $ticket->public_id),
            Str::uuid().'.'.$file->extension(),
            $disk,
        );

        abort_if($path === false, 500, 'The attachment could not be stored.');

        try {
            $attachment = $ticket->attachments()->create([
                'uploaded_by_id' => $request->user()->id,
                'disk' => $disk,
                'path' => $path,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'scan_status' => 'pending',
            ]);
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }
        app(AttachmentScanner::class)->scan($attachment);
        if ($attachment->fresh()->scan_status !== 'clean') {
            return back()->withErrors(['attachment' => 'The attachment was quarantined and cannot be used.']);
        }
        app(TicketNotifier::class)->attachmentAdded($ticket->loadMissing(['requester', 'assignee']), $request->user());

        return back()->with('success', 'Attachment uploaded securely.');
    }

    public function download(TenantContext $context, string $school, string $attachmentPublicId): StreamedResponse
    {
        $attachment = $this->attachment($attachmentPublicId, $context);
        Gate::authorize('view', $attachment);
        abort_unless($attachment->scan_status === 'clean', 423, 'This attachment is quarantined pending a successful safety scan.');
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(TenantContext $context, string $school, string $attachmentPublicId): RedirectResponse
    {
        $attachment = $this->attachment($attachmentPublicId, $context);
        Gate::authorize('delete', $attachment);
        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();

        return back()->with('success', 'Attachment deleted.');
    }

    private function ticket(string $publicId, TenantContext $context): Ticket
    {
        return Ticket::withoutGlobalScopes()->where('tenant_id', $context->id())->where('public_id', $publicId)->firstOrFail();
    }

    private function attachment(string $publicId, TenantContext $context): TicketAttachment
    {
        return TicketAttachment::withoutGlobalScopes()
            ->where('tenant_id', $context->id())
            ->where('public_id', $publicId)
            ->with('ticket')
            ->firstOrFail();
    }
}
