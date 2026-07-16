@extends('auth.layout')
@section('title','Login')
@section('content')
<div class="mb-4"><span class="auth-label">WELCOME BACK</span><h2>Log in to your school</h2><p class="text-secondary">Use your school workspace and account details.</p></div>
<form method="POST" action="{{ route('login') }}">@csrf
<div class="mb-3"><label class="form-label" for="school_slug">School name or workspace</label><div class="input-group"><span class="input-group-text"><i class="bi bi-buildings"></i></span><input class="form-control" id="school_slug" name="school_slug" value="{{ old('school_slug') }}" placeholder="Saint Patrick or saint-patrick" required autofocus></div><div class="form-text">You can enter the school name or its workspace slug.</div></div>
<div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required></div>
<div class="mb-3"><div class="d-flex justify-content-between"><label class="form-label" for="password">Password</label><a href="{{ route('password.request') }}">Forgot password?</a></div><input class="form-control" type="password" id="password" name="password" required></div>
<div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" value="1" id="remember"><label class="form-check-label" for="remember">Keep me signed in</label></div>
<button class="btn btn-primary w-100" type="submit">Log in <i class="bi bi-arrow-right"></i></button></form>
<p class="auth-switch">Setting up a new school? <a href="{{ route('register') }}">Start your free trial</a></p>
@endsection
