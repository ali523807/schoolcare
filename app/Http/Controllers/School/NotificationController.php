<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        return view('school.notifications.index', [
            'school' => $context->tenant(),
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Notifications marked as read.');
    }

    public function read(Request $request, TenantContext $context, string $school, string $notification): RedirectResponse
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        abort_unless((int) ($record->data['tenant_id'] ?? 0) === $context->id(), 404);
        $record->markAsRead();

        return redirect()->route('school.tickets.show', [
            $context->tenant()->slug,
            $record->data['ticket_public_id'],
        ]);
    }
}
