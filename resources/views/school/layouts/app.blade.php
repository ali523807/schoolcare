<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title','Dashboard') — {{ $school->name }}</title>@vite(['resources/css/app.css','resources/css/dashboard.css','resources/css/sidebar.css','resources/js/app.js'])</head>
<body class="dashboard-body">
<aside class="dashboard-sidebar" data-dashboard-sidebar>
    <a class="sidebar-brand" href="{{ route('school.dashboard',$school->slug) }}"><span><i class="bi bi-shield-check"></i></span><div><strong>SchoolCare</strong><small>Care. Connect. Resolve.</small></div></a>
    <nav class="sidebar-nav">
        @if(in_array(auth()->user()->role,['parent','student']))
            <a class="{{ request()->routeIs('school.my-tickets') ? 'active' : '' }}" href="{{ route('school.my-tickets',$school->slug) }}"><i class="bi bi-ticket"></i> My Tickets</a>
            <a href="{{ route('school.tickets.create',$school->slug) }}"><i class="bi bi-plus-circle"></i> Create Ticket</a>
        @else
            <a class="{{ request()->routeIs('school.dashboard') ? 'active' : '' }}" href="{{ route('school.dashboard',$school->slug) }}"><i class="bi bi-grid"></i> Dashboard</a>
            @foreach([['grievance','bi-shield-exclamation','Grievances'],['helpdesk','bi-tools','Helpdesk'],['incident','bi-exclamation-triangle','Incidents'],['suggestion','bi-lightbulb','Suggestions'],['appreciation','bi-star','Appreciations'],['lost_and_found','bi-bag','Lost & Found']] as [$type,$icon,$label])<a class="{{ request('type')===$type ? 'active' : '' }}" href="{{ route('school.tickets.index',[$school->slug,'type'=>$type]) }}"><i class="bi {{ $icon }}"></i> {{ $label }}</a>@endforeach
            @if(in_array(auth()->user()->role,['principal','admin']))<span class="nav-section">MANAGEMENT</span><a class="{{ request()->routeIs('school.users.*') ? 'active' : '' }}" href="{{ route('school.users.index',$school->slug) }}"><i class="bi bi-people"></i> Users</a><a class="{{ request()->routeIs('school.students.*') ? 'active' : '' }}" href="{{ route('school.students.index',$school->slug) }}"><i class="bi bi-mortarboard"></i> Students</a><a class="{{ request()->routeIs('school.departments.*') ? 'active' : '' }}" href="{{ route('school.departments.index',$school->slug) }}"><i class="bi bi-diagram-3"></i> Departments</a><a href="#"><i class="bi bi-bar-chart"></i> Reports</a><a class="{{ request()->routeIs('school.audit.*') ? 'active' : '' }}" href="{{ route('school.audit.index',$school->slug) }}"><i class="bi bi-clock-history"></i> Audit Log</a>@if(auth()->user()->role==='principal')<a class="{{ request()->routeIs('school.sla.*') ? 'active' : '' }}" href="{{ route('school.sla.index',$school->slug) }}"><i class="bi bi-stopwatch"></i> SLA Settings</a><a class="{{ request()->routeIs('school.security.*') ? 'active' : '' }}" href="{{ route('school.security.index',$school->slug) }}"><i class="bi bi-shield-lock"></i> Security</a>@endif @endif
        @endif
    </nav>
    <div class="sidebar-school"><i class="bi bi-buildings"></i><div><strong>{{ $school->name }}</strong><small>{{ ucfirst($school->plan) }} plan</small></div></div>
</aside>
<div class="dashboard-shell">
    <header class="dashboard-topbar"><button class="sidebar-toggle" data-sidebar-toggle><i class="bi bi-list"></i></button><div class="topbar-search"><i class="bi bi-search"></i><input placeholder="Search tickets, users, categories..."></div><a class="btn btn-light position-relative" href="{{ route('school.notifications.index',$school->slug) }}" title="Notifications"><i class="bi bi-bell"></i>@if(auth()->user()->unreadNotifications()->count())<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif</a><div class="topbar-user"><span class="user-avatar">{{ collect(explode(' ',auth()->user()->name))->map(fn($part)=>mb_substr($part,0,1))->take(2)->join('') }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div><form method="POST" action="{{ route('logout',$school->slug) }}">@csrf<button title="Logout"><i class="bi bi-box-arrow-right"></i></button></form></div></header>
    <main class="dashboard-content">@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif @yield('content')</main>
</div>
</body></html>
