@extends('auth.layout')
@section('title','Accept Invitation')
@section('content')
<span class="auth-label">YOU ARE INVITED</span><h2>Join {{ $school->name }}</h2><p class="text-secondary">Hello {{ $invitation->name }}. Create a password for your {{ ucfirst($invitation->role) }} account.</p><form method="POST" action="{{ route('invitation.store',[$school->slug,$token]) }}">@csrf<div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="{{ $invitation->email }}" disabled></div><div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" required></div><div class="mb-4"><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required></div><button class="btn btn-primary w-100">Accept Invitation</button></form>
@endsection
