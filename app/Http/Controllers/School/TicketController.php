<?php

namespace App\Http\Controllers\School;

use App\Domain\Tickets\Actions\TransitionTicket;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        $query = Ticket::query()->with(['category', 'requester', 'assignee'])->latest();
        $user = $request->user();

        if (! in_array($user->role, ['principal', 'admin'])) {
            $query->where(fn ($builder) => $builder->where('requester_id', $user->id)->orWhere('assignee_id', $user->id));
        }

        $query
            ->when($request->filled('search'), fn ($builder) => $builder->where(fn ($nested) => $nested->where('ticket_number', 'like', '%'.$request->string('search').'%')->orWhere('subject', 'like', '%'.$request->string('search').'%')))
            ->when($request->filled('type'), fn ($builder) => $builder->where('type', $request->string('type')))
            ->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')))
            ->when($request->filled('priority'), fn ($builder) => $builder->where('priority', $request->string('priority')))
            ->when($request->filled('category'), fn ($builder) => $builder->where('category_id', $request->integer('category')));

        return view('school.tickets.index', [
            'school' => $context->tenant(),
            'tickets' => $query->paginate(12)->withQueryString(),
            'types' => TicketType::cases(),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request, TenantContext $context): View
    {
        return view('school.tickets.create', [
            'school' => $context->tenant(),
            'types' => TicketType::cases(),
            'priorities' => TicketPriority::cases(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedType' => TicketType::tryFrom($request->string('type')->value()) ?? TicketType::Grievance,
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(TicketType::class)],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('tenant_id', $context->id())],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'is_confidential' => ['nullable', 'boolean'],
        ]);

        $category = Category::query()->findOrFail($validated['category_id']);
        $assignee = $category->department_id
            ? User::query()->where('department_id', $category->department_id)->whereIn('role', ['principal', 'admin', 'teacher', 'staff'])->where('status', 'active')->first()
            : null;

        Ticket::create([
            ...$validated,
            'requester_id' => $request->user()->id,
            'assignee_id' => $assignee?->id,
            'status' => $assignee ? TicketStatus::Assigned : TicketStatus::New,
            'is_confidential' => $request->boolean('is_confidential'),
        ]);

        return redirect()->route('school.dashboard', $context->tenant()->slug)->with('success', 'Ticket created successfully.');
    }

    public function show(Request $request, TenantContext $context, string $school, string $ticketPublicId): View
    {
        $record = $this->ticket($ticketPublicId);
        abort_unless($this->canView($request->user(), $record), 403);
        $record->load(['category', 'requester', 'assignee', 'comments.user', 'statusHistory.changedBy']);

        return view('school.tickets.show', [
            'school' => $context->tenant(),
            'ticket' => $record,
            'staff' => User::query()->whereIn('role', ['principal', 'admin', 'staff', 'teacher'])->where('status', 'active')->orderBy('name')->get(),
            'nextStatuses' => $record->status->allowedTransitions(),
        ]);
    }

    public function assign(Request $request, TenantContext $context, string $school, string $ticketPublicId): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['principal', 'admin']), 403);
        $validated = $request->validate(['assignee_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $context->id())->whereIn('role', ['principal', 'admin', 'teacher', 'staff'])->where('status', 'active'))]]);
        $record = $this->ticket($ticketPublicId);
        $record->update(['assignee_id' => $validated['assignee_id'] ?? null]);

        if ($record->status === TicketStatus::New && $record->assignee_id) {
            app(TransitionTicket::class)->handle($record, TicketStatus::Assigned, $request->user(), 'Ticket assigned');
        }

        return back()->with('success', 'Assignment updated.');
    }

    public function transition(Request $request, string $school, string $ticketPublicId, TransitionTicket $transition): RedirectResponse
    {
        $record = $this->ticket($ticketPublicId);
        abort_unless(in_array($request->user()->role, ['principal', 'admin']) || $record->assignee_id === $request->user()->id, 403);
        $validated = $request->validate(['status' => ['required', Rule::in(collect($record->status->allowedTransitions())->map->value->all())], 'reason' => ['nullable', 'string', 'max:500']]);
        $transition->handle($record, TicketStatus::from($validated['status']), $request->user(), $validated['reason'] ?? null);

        return back()->with('success', 'Ticket status updated.');
    }

    public function comment(Request $request, string $school, string $ticketPublicId): RedirectResponse
    {
        $record = $this->ticket($ticketPublicId);
        abort_unless($this->canView($request->user(), $record), 403);
        $validated = $request->validate(['body' => ['required', 'string', 'max:3000'], 'is_internal' => ['nullable', 'boolean']]);
        $isInternal = $request->boolean('is_internal') && in_array($request->user()->role, ['principal', 'admin', 'staff', 'teacher']);
        $record->comments()->create(['user_id' => $request->user()->id, 'body' => $validated['body'], 'is_internal' => $isInternal]);

        return back()->with('success', 'Comment added.');
    }

    private function ticket(string $publicId): Ticket
    {
        return Ticket::withoutGlobalScopes()
            ->where('tenant_id', app(TenantContext::class)->id())
            ->where('public_id', $publicId)
            ->firstOrFail();
    }

    private function canView(User $user, Ticket $ticket): bool
    {
        return ! $ticket->is_confidential || in_array($user->role, ['principal', 'admin']) || $ticket->requester_id === $user->id || $ticket->assignee_id === $user->id;
    }
}
