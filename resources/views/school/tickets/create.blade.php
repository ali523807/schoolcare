@extends('school.layouts.app')
@section('title', 'Create Ticket')
@section('content')
<div class="dashboard-heading"><div><h1>Create New Ticket</h1><p>Submit a concern or service request to the right school team.</p></div><a class="btn btn-outline-secondary" href="{{ route('school.dashboard', $school->slug) }}"><i class="bi bi-arrow-left"></i> Dashboard</a></div>
<div class="panel mx-auto" style="max-width:850px">
<form method="POST" action="{{ route('school.tickets.store', $school->slug) }}">@csrf
<div class="row g-4">
<div class="col-12"><label class="form-label fw-bold">Ticket type</label><div class="row g-2">@foreach($types as $type)<div class="col-6 col-md-4"><input class="btn-check" type="radio" name="type" id="type-{{ $type->value }}" value="{{ $type->value }}" @checked(old('type', $selectedType->value) === $type->value)><label class="btn btn-outline-primary w-100 text-start" for="type-{{ $type->value }}">{{ str($type->value)->replace('_', ' ')->title() }}</label></div>@endforeach</div></div>
<div class="col-md-7"><label class="form-label fw-bold" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id" required><option value="">Select category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select>@if($categories->isEmpty())<div class="form-text text-danger">No categories are configured for this school yet.</div>@endif</div>
<div class="col-md-5"><label class="form-label fw-bold" for="priority">Priority</label><select class="form-select" id="priority" name="priority" required>@foreach($priorities as $priority)<option value="{{ $priority->value }}" @selected(old('priority', 'normal') === $priority->value)>{{ ucfirst($priority->value) }}</option>@endforeach</select></div>
<div class="col-12"><label class="form-label fw-bold" for="subject">Subject</label><input class="form-control" id="subject" name="subject" value="{{ old('subject') }}" maxlength="180" required></div>
<div class="col-12"><label class="form-label fw-bold" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="6" required>{{ old('description') }}</textarea></div>
<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_confidential" value="1" id="is_confidential" @checked(old('is_confidential'))><label class="form-check-label" for="is_confidential">Mark this ticket confidential</label></div></div>
<div class="col-12 d-flex justify-content-end gap-2"><a class="btn btn-light" href="{{ route('school.dashboard', $school->slug) }}">Cancel</a><button class="btn btn-primary" @disabled($categories->isEmpty())>Submit Ticket <i class="bi bi-arrow-right"></i></button></div>
</div></form></div>
@endsection
