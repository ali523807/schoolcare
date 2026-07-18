<?php

namespace App\Http\Controllers\School;

use App\Domain\Tickets\Actions\TransitionTicket;
use App\Domain\Tickets\Enums\TicketPriority;
use App\Domain\Tickets\Enums\TicketStatus;
use App\Domain\Tickets\Enums\TicketType;
use App\Domain\Tickets\Services\SlaDeadlineCalculator;
use App\Domain\Tickets\Services\TicketNotifier;
use App\Domain\Tickets\Services\TicketRouter;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        $query = Ticket::query()->visibleTo($request->user())->with(['category', 'requester', 'assignee'])->latest();
        $user = $request->user();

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
            'students' => $this->availableStudents($request->user()),
            'staff' => User::query()->whereIn('role', ['principal', 'admin', 'teacher', 'staff'])->where('status', 'active')->orderBy('name')->get(),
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
            'implicated_user_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $context->id())->whereIn('role', ['principal', 'admin', 'teacher', 'staff']))],
            'student_id' => ['nullable', Rule::exists('students', 'id')->where('tenant_id', $context->id())],
        ]);

        if (! empty($validated['student_id']) && ! $this->availableStudents($request->user())->contains('id', $validated['student_id'])) {
            abort(403, 'You are not authorized to submit a ticket concerning this student.');
        }

        $category = Category::query()->findOrFail($validated['category_id']);
        if ($category->type->value !== $validated['type']) {
            throw ValidationException::withMessages(['category_id' => 'Choose a category that matches the selected request type.']);
        }
        if (in_array($request->user()->role, ['parent', 'student'], true)) {
            $validated['priority'] = TicketPriority::Normal->value;
        }
        $allowsImplicatedUser = in_array($validated['type'], [TicketType::Grievance->value, TicketType::Incident->value], true);
        $isSafeguarding = $category->is_sensitive;
        $assignee = app(TicketRouter::class)->assigneeFor($category);
        if ($assignee?->id === ($validated['implicated_user_id'] ?? null)) {
            $assignee = null;
        }
        $policy = SlaPolicy::query()->where('category_id', $category->id)->where('priority', $validated['priority'])->where('is_active', true)->first();
        $dueAt = $policy ? app(SlaDeadlineCalculator::class)->addBusinessMinutes($context->tenant(), now(), $policy->resolution_minutes) : null;

        $ticket = Ticket::create([
            ...$validated,
            'requester_id' => $request->user()->id,
            'student_id' => $validated['student_id'] ?? null,
            'assignee_id' => $assignee?->id,
            'implicated_user_id' => $allowsImplicatedUser ? ($validated['implicated_user_id'] ?? null) : null,
            'status' => $assignee ? TicketStatus::Assigned : TicketStatus::New,
            'is_confidential' => $isSafeguarding || $request->boolean('is_confidential'),
            'is_safeguarding' => $isSafeguarding,
            'safeguarding_severity' => $isSafeguarding ? 'unassessed' : null,
            'due_at' => $dueAt,
        ]);
        if ($isSafeguarding) {
            User::query()->whereIn('role', ['principal', 'admin'])->where('status', 'active')
                ->when($ticket->implicated_user_id, fn ($query) => $query->whereKeyNot($ticket->implicated_user_id))
                ->each(fn (User $reviewer) => $ticket->participants()->create(['user_id' => $reviewer->id, 'role' => 'reviewer', 'added_by_id' => $request->user()->id]));
        }
        app(TicketNotifier::class)->created($ticket, $request->user());

        return redirect()->route('school.dashboard', $context->tenant()->slug)->with('success', 'Ticket created successfully.');
    }

    public function show(Request $request, TenantContext $context, string $school, string $ticketPublicId): View
    {
        $record = $this->ticket($ticketPublicId);
        Gate::authorize('view', $record);
        if ($record->is_safeguarding) {
            ActivityLog::create(['actor_id' => $request->user()->id, 'action' => 'safeguarding.case_viewed', 'subject_type' => Ticket::class, 'subject_id' => $record->id, 'metadata' => ['public_id' => $record->public_id], 'ip_address' => $request->ip()]);
        }
        $record->load([
            'category',
            'requester',
            'student.schoolClass',
            'assignee',
            'comments' => fn ($query) => $query
                ->when($request->user()->cannot('viewInternalNotes', $record), fn ($comments) => $comments->where('visibility', 'public'))
                ->when($request->user()->can('viewInternalNotes', $record) && $request->user()->cannot('viewRestrictedNotes', $record), fn ($comments) => $comments->whereIn('visibility', ['public', 'internal']))
                ->with('user'),
            'attachments.uploadedBy',
            'participants.user',
            'implicatedUser',
            'statusHistory.changedBy',
        ]);

        return view('school.tickets.show', [
            'school' => $context->tenant(),
            'ticket' => $record,
            'staff' => User::query()->whereIn('role', ['principal', 'admin', 'staff', 'teacher'])->where('status', 'active')->orderBy('name')->get(),
            'nextStatuses' => $record->status->allowedTransitions(),
        ]);
    }

    public function assign(Request $request, TenantContext $context, string $school, string $ticketPublicId): RedirectResponse
    {
        $record = $this->ticket($ticketPublicId);
        Gate::authorize('assign', $record);
        $validated = $request->validate(['assignee_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $context->id())->whereIn('role', ['principal', 'admin', 'teacher', 'staff'])->where('status', 'active'))]]);
        abort_if(filled($validated['assignee_id'] ?? null) && (int) $validated['assignee_id'] === $record->implicated_user_id, 422, 'The implicated person cannot be assigned to this case.');
        $record->update(['assignee_id' => $validated['assignee_id'] ?? null]);

        if ($record->status === TicketStatus::New && $record->assignee_id) {
            app(TransitionTicket::class)->handle($record, TicketStatus::Assigned, $request->user(), 'Ticket assigned');
        }
        if ($record->assignee_id) {
            app(TicketNotifier::class)->assigned($record->load('assignee'), $request->user());
        }

        return back()->with('success', 'Assignment updated.');
    }

    public function transition(Request $request, string $school, string $ticketPublicId, TransitionTicket $transition): RedirectResponse
    {
        $record = $this->ticket($ticketPublicId);
        Gate::authorize('transition', $record);
        $validated = $request->validate(['status' => ['required', Rule::in(collect($record->status->allowedTransitions())->map->value->all())], 'reason' => ['nullable', 'string', 'max:500']]);
        $transition->handle($record, TicketStatus::from($validated['status']), $request->user(), $validated['reason'] ?? null);

        return back()->with('success', 'Ticket status updated.');
    }

    public function comment(Request $request, string $school, string $ticketPublicId): RedirectResponse
    {
        $record = $this->ticket($ticketPublicId);
        Gate::authorize('comment', $record);
        $validated = $request->validate(['body' => ['required', 'string', 'max:3000'], 'visibility' => ['nullable', Rule::in(['public', 'internal', 'restricted'])], 'is_internal' => ['nullable', 'boolean']]);
        $visibility = $validated['visibility'] ?? ($request->boolean('is_internal') ? 'internal' : 'public');
        if ($visibility === 'internal' && $request->user()->cannot('createInternalNotes', $record)) {
            $visibility = 'public';
        }
        if ($visibility === 'restricted' && $request->user()->cannot('viewRestrictedNotes', $record)) {
            abort(403);
        }
        $isInternal = $visibility !== 'public';
        $record->comments()->create(['user_id' => $request->user()->id, 'body' => $validated['body'], 'is_internal' => $isInternal, 'visibility' => $visibility]);
        app(TicketNotifier::class)->commented($record->loadMissing(['requester', 'assignee']), $request->user(), $visibility);

        return back()->with('success', 'Comment added.');
    }

    private function ticket(string $publicId): Ticket
    {
        return Ticket::withoutGlobalScopes()
            ->where('tenant_id', app(TenantContext::class)->id())
            ->where('public_id', $publicId)
            ->firstOrFail();
    }

    private function availableStudents(User $user)
    {
        if ($user->role === 'parent') {
            return $user->guardedStudents()->where('students.status', 'active')->wherePivot('can_submit_tickets', true)->orderBy('students.name')->get();
        }

        if (in_array($user->role, ['principal', 'admin', 'teacher', 'staff'], true)) {
            return Student::query()->where('status', 'active')->orderBy('name')->get();
        }

        return collect();
    }
}
