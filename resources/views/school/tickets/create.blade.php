@extends('school.layouts.app')
@section('title', 'Create Ticket')
@section('content')
@php
    $role = auth()->user()->role;
    $isPortalUser = in_array($role, ['parent', 'student'], true);
    $canSetPriority = in_array($role, ['principal', 'admin', 'teacher', 'staff'], true);
    $roleContent = match ($role) {
        'parent' => ['title' => 'How can we help?', 'intro' => 'Share a concern or request for your family and we will route it to the right school team.', 'detail' => 'Tell us enough to understand and respond to your request.'],
        'student' => ['title' => 'How can we support you?', 'intro' => 'Ask for help, report a concern, or share an idea safely with your school.', 'detail' => 'Explain what happened in your own words. You can mark sensitive concerns confidential.'],
        'teacher', 'staff' => ['title' => 'Create a staff ticket', 'intro' => 'Report an operational request or student concern to the responsible school team.', 'detail' => 'Add the operational context needed for assignment and triage.'],
        default => ['title' => 'Create a new ticket', 'intro' => 'Log and route a school request, concern, or incident.', 'detail' => 'Set the initial triage details for the receiving team.'],
    };
    $selectedTypeValue = old('type', $selectedType->value);
    $typePresentation = [
        'grievance' => ['icon' => 'bi-shield-exclamation', 'description' => 'Raise a concern or complaint', 'tone' => 'rose'],
        'helpdesk' => ['icon' => 'bi-tools', 'description' => 'Request operational support', 'tone' => 'blue'],
        'incident' => ['icon' => 'bi-exclamation-triangle', 'description' => 'Report a safety incident', 'tone' => 'amber'],
        'suggestion' => ['icon' => 'bi-lightbulb', 'description' => 'Share an idea or improvement', 'tone' => 'violet'],
        'appreciation' => ['icon' => 'bi-star', 'description' => 'Recognize excellent support', 'tone' => 'emerald'],
        'lost_and_found' => ['icon' => 'bi-briefcase', 'description' => 'Report a lost or found item', 'tone' => 'cyan'],
    ];
@endphp

<div class="dashboard-heading">
    <div><h1>{{ $roleContent['title'] }}</h1><p>{{ $roleContent['intro'] }}</p></div>
    <a class="btn btn-outline-secondary" href="{{ $isPortalUser ? route('school.my-tickets', $school->slug) : route('school.dashboard', $school->slug) }}"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="panel ticket-create-panel mx-auto">
    <form method="POST" action="{{ route('school.tickets.store', $school->slug) }}" data-ticket-create-form>
        @csrf
        @if($errors->any())
            <div class="alert alert-danger" role="alert"><strong>Please check the form.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="ticket-form-section">
            <div class="ticket-form-step"><span>1</span><div><strong>Choose a request type</strong><small>This helps us send your ticket to the correct team.</small></div></div>
            <fieldset class="ticket-type-fieldset">
                <legend class="visually-hidden">Ticket type</legend>
                <div class="ticket-type-grid">
                    @foreach($types as $type)
                        @php($presentation = $typePresentation[$type->value])
                        <div class="ticket-type-option">
                            <input class="btn-check" type="radio" name="type" id="type-{{ $type->value }}" value="{{ $type->value }}" @checked($selectedTypeValue === $type->value)>
                            <label class="ticket-type-card ticket-type-{{ $presentation['tone'] }}" for="type-{{ $type->value }}">
                                <span class="ticket-type-icon"><i class="bi {{ $presentation['icon'] }}"></i></span>
                                <span class="ticket-type-copy"><strong>{{ str($type->value)->replace('_', ' ')->title() }}</strong><small>{{ $presentation['description'] }}</small></span>
                                <span class="ticket-type-check"><i class="bi bi-check-lg"></i></span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </fieldset>
        </div>

        <div class="ticket-form-section">
            <div class="ticket-form-step"><span>2</span><div><strong>Add the details</strong><small>{{ $roleContent['detail'] }}</small></div></div>
            <div class="row g-4">
                <div class="{{ $isPortalUser ? 'col-12' : 'col-md-7' }}">
                    <label class="form-label fw-bold" for="category_id">Category</label>
                    <select class="form-select" id="category_id" name="category_id" data-category-select required>
                        <option value="">Select a category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" data-ticket-type="{{ $category->type->value }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text" data-category-help>Only categories for the selected request type are shown.</div>
                    <div class="form-text text-danger d-none" data-category-empty>No active categories are configured for this request type.</div>
                </div>

                @unless($canSetPriority)
                    <input type="hidden" name="priority" value="normal">
                    <div class="col-12"><div class="ticket-triage-note"><i class="bi bi-shield-check"></i><div><strong>Priority is reviewed by the school</strong><small>Submit accurate details. Urgent safety reports are escalated during triage.</small></div></div></div>
                @else
                    <div class="col-md-5"><label class="form-label fw-bold" for="priority">Priority</label><select class="form-select" id="priority" name="priority" required>@foreach($priorities as $priority)<option value="{{ $priority->value }}" @selected(old('priority', 'normal') === $priority->value)>{{ ucfirst($priority->value) }}</option>@endforeach</select></div>
                @endunless

                @if($role !== 'student')
                    <div class="col-12">
                        <label class="form-label fw-bold" for="student_id">{{ $role === 'parent' ? 'Who is this about?' : 'Student concerned' }} <span class="text-secondary fw-normal">(optional)</span></label>
                        <select class="form-select" id="student_id" name="student_id"><option value="">{{ $role === 'parent' ? 'General family request / no student selected' : 'General request / no student selected' }}</option>@foreach($students as $student)<option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->name }} · {{ $student->admission_number }}</option>@endforeach</select>
                        @if($role === 'parent' && $students->isEmpty())<div class="form-text">No student is linked to this account yet. You can still submit a general ticket.</div>@endif
                    </div>
                @else
                    <div class="col-12"><div class="ticket-triage-note"><i class="bi bi-person-check"></i><div><strong>This ticket will be submitted from your student account</strong><small>You do not need to choose your name. The school can see who submitted the request.</small></div></div></div>
                @endif

                <div class="col-12" data-involved-field>
                    <label class="form-label fw-bold" for="implicated_user_id">Staff member involved <span class="text-secondary fw-normal">(optional)</span></label>
                    <select class="form-select" id="implicated_user_id" name="implicated_user_id"><option value="">Prefer not to say / not listed</option>@foreach($staff as $person)<option value="{{ $person->id }}" @selected(old('implicated_user_id') == $person->id)>{{ $person->name }} · {{ ucfirst($person->role) }}</option>@endforeach</select>
                    <div class="form-text">Use this only when the grievance or incident concerns a specific staff member.</div>
                </div>

                <div class="col-12"><label class="form-label fw-bold" for="subject">Short summary</label><input class="form-control" id="subject" name="subject" value="{{ old('subject') }}" maxlength="180" placeholder="Briefly describe your request" required></div>
                <div class="col-12"><label class="form-label fw-bold" for="description">What happened?</label><textarea class="form-control" id="description" name="description" rows="6" placeholder="Include the important details, dates, locations, or steps already taken." required>{{ old('description') }}</textarea><div class="form-text">Avoid including passwords, payment details, or unnecessary sensitive information.</div></div>
            </div>
        </div>

        <div class="ticket-form-section ticket-form-final">
            <label class="ticket-confidential-option" for="is_confidential"><input class="form-check-input" type="checkbox" name="is_confidential" value="1" id="is_confidential" @checked(old('is_confidential'))><span><strong>Keep this ticket confidential</strong><small>Access will be limited according to school safeguarding policy.</small></span></label>
            <div class="ticket-danger-note" data-danger-note><i class="bi bi-exclamation-triangle-fill"></i><div><strong>Is anyone in immediate danger?</strong><span>Do not wait for an online response. Contact local emergency services and the school’s safeguarding lead immediately.</span></div></div>
            <div class="ticket-form-actions"><a class="btn btn-light" href="{{ $isPortalUser ? route('school.my-tickets', $school->slug) : route('school.dashboard', $school->slug) }}">Cancel</a><button class="btn btn-primary px-4" data-submit-ticket @disabled($categories->isEmpty())>Submit Ticket <i class="bi bi-arrow-right"></i></button></div>
        </div>
    </form>
</div>
@endsection
