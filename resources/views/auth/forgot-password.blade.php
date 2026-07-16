@extends('auth.layout')
@section('title','Forgot Password')
@section('content')
<div class="mb-4"><span class="auth-label">ACCOUNT RECOVERY</span><h2>Reset your password</h2><p class="text-secondary">Enter your school workspace and email. We’ll send a secure reset link if they match an account.</p></div><form method="POST" action="{{ route('password.email') }}">@csrf<div class="mb-3"><label class="form-label" for="school_slug">School workspace</label><input class="form-control" id="school_slug" name="school_slug" value="{{ old('school_slug') }}" placeholder="greenfield" required autofocus></div><div class="mb-4"><label class="form-label" for="email">Email address</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required></div><button class="btn btn-primary w-100">Email Reset Link</button></form><p class="auth-switch"><a href="{{ route('login') }}"><i class="bi bi-arrow-left"></i> Back to login</a></p>
@endsection
